<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 代理转发服务（核心编排层）
 *
 * 职责：
 * - 流式/非流式 chat/completions 转发
 * - 多账号智能分配（配额预检 + 槽位复用 + 故障转移）
 * - OpenAI 兼容响应格式化
 * - 调用日志记录
 */
class ProxyService
{
    protected FreebuffApiClient $client;
    protected AccountService $accountService;
    protected SlotService $slotService;
    protected QuotaService $quotaService;
    protected LogService $logService;

    public function __construct(
        FreebuffApiClient $client,
        AccountService $accountService,
        SlotService $slotService,
        QuotaService $quotaService,
        LogService $logService
    ) {
        $this->client = $client;
        $this->accountService = $accountService;
        $this->slotService = $slotService;
        $this->quotaService = $quotaService;
        $this->logService = $logService;
    }

    /**
     * 流式聊天补全（SSE 透传）
     */
    public function streamChatCompletions(array $payload, string $clientIp): StreamedResponse
    {
        return response()->stream(function () use ($payload, $clientIp) {
            ignore_user_abort(true);
            set_time_limit(0);
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
            ob_implicit_flush(true);

            $this->doStreamChat($payload, $clientIp);
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
        ]);
    }

    /**
     * 流式聊天补全核心逻辑
     */
    protected function doStreamChat(array $payload, string $clientIp): void
    {
        $startTime = microtime(true);
        $model = $payload['model'] ?? config('apps.cmspro.freebuffproxy.default_model', 'deepseek/deepseek-v4-flash');
        $activeCount = Account::where('status', Account::STATUS_ACTIVE)->count();
        $maxRetries = max(1, min($activeCount, (int) config('apps.cmspro.freebuffproxy.max_account_retries', 3)));
        $triedAccountIds = [];
        $accountId = null;
        $success = false;
        $usage = null;
        $errorMsg = null;

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            $account = $this->accountService->getAvailableAccount($triedAccountIds, $model);
            if (!$account) {
                $msg = $attempt === 0
                    ? '无可用 Freebuff 账号，请先在后台添加账号'
                    : '所有 Freebuff 账号对此模型均不可用（配额耗尽或认证失败），请检查账号状态或更换模型';
                echo $this->formatSseError($msg, 'server_error');
                echo "data: [DONE]\n\n";
                break;
            }

            $triedAccountIds[] = $account->id;
            $accountId = $account->id;
            $streamingStarted = false;
            try {
                $slot = $this->slotService->acquire($account, $model);
                if (!$slot) {
                    Log::warning('[Freebuffproxy] 槽位建立失败，切换下一账号', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'attempt'    => $attempt + 1,
                    ]);
                    continue;
                }

                $runId = $this->client->startAgentRun($account->token, $account->user_id);
                if (!$runId) {
                    throw new FreebuffApiException('获取 agent runId 失败');
                }

                $clientId = (string) Str::uuid();

                $stream = $this->client->startChatStream($account->token, $account->user_id, $payload, $runId, $clientId);

                // 连接建立成功，开始流式输出。此后异常不再切换账号，避免 SSE 流损坏
                $streamingStarted = true;

                $summary = $this->client->parseSseStream($stream, function ($chunk) {
                    echo 'data: ' . json_encode($chunk, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
                });

                $usage = $summary['usage'];

                if (empty($summary['finish_reason'])) {
                    echo $this->formatSseChunk([
                        'choices' => [[
                            'index'         => 0,
                            'delta'         => new \stdClass(),
                            'finish_reason' => 'stop',
                        ]],
                    ]);
                }

                echo "data: [DONE]\n\n";

                $this->accountService->updateLastUsed($account);
                // 仅新建会话时消耗配额（复用槽位多轮对话不额外消耗）
                if (!empty($slot['is_new'])) {
                    $this->quotaService->consume($account, $model);
                }
                $success = true;
                break;

            } catch (FreebuffApiException $e) {
                $errorMsg = $e->getMessage();
                if ($e->isCreditsExhausted()) {
                    // credits 余额耗尽是账号级问题，所有账号均受影响，切换账号/模型均无效
                    Log::warning('[Freebuffproxy] 账号 credits 余额耗尽，停止重试', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'model'      => $model,
                        'error'      => $errorMsg,
                    ]);
                    echo $this->formatSseError('Freebuff 账号 credits 余额已耗尽，请到 https://www.codebuff.com/usage 充值后重试', 'insufficient_quota');
                    echo "data: [DONE]\n\n";
                    break;
                }
                if ($e->isQuotaExhausted()) {
                    Log::info('[Freebuffproxy] 账号+模型配额耗尽，切换下一账号', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'model'      => $model,
                        'attempt'    => $attempt + 1,
                    ]);
                    continue;
                }
                if ($e->isConnectionError() && !$streamingStarted && $attempt < $maxRetries - 1) {
                    // 仅连接建立阶段失败才重试；已开始流式输出则不再切换账号
                    Log::warning('[Freebuffproxy] 网络连接失败，重试下一账号', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'attempt'    => $attempt + 1,
                        'error'      => $errorMsg,
                    ]);
                    continue;
                }
                if ($e->isAuthError()) {
                    $this->accountService->markAuthFailed($account, $errorMsg);
                    if ($attempt < $maxRetries - 1) {
                        Log::warning('[Freebuffproxy] 账号认证失败(401)，已禁用并切换下一账号', [
                            'account_id' => $account->id,
                            'name'       => $account->name,
                            'attempt'    => $attempt + 1,
                            'error'      => $errorMsg,
                        ]);
                        continue;
                    }
                    echo $this->formatSseError($errorMsg, 'authentication_error');
                    echo "data: [DONE]\n\n";
                    break;
                }
                Log::warning('[Freebuffproxy] 账号调用失败，切换下一账号重试', [
                    'account_id'  => $account->id,
                    'name'        => $account->name,
                    'attempt'     => $attempt + 1,
                    'status_code' => $e->statusCode,
                    'error'       => $errorMsg,
                    'final'       => $attempt >= $maxRetries - 1,
                ]);
                if ($attempt < $maxRetries - 1) {
                    continue;
                }
                echo $this->formatSseError($errorMsg, 'api_error');
                echo "data: [DONE]\n\n";
                break;
            }
        }

        $this->logService->log([
            'account_id'        => $accountId,
            'model'             => $model,
            'stream'            => 1,
            'prompt_tokens'     => $usage['prompt_tokens'] ?? null,
            'completion_tokens' => $usage['completion_tokens'] ?? null,
            'total_tokens'      => $usage['total_tokens'] ?? null,
            'duration_ms'       => (int) ((microtime(true) - $startTime) * 1000),
            'status'            => $success ? 'success' : 'failed',
            'error_message'     => $success ? null : ($errorMsg ?? '流式调用失败'),
            'client_ip'         => $clientIp,
        ]);
    }

    /**
     * 非流式聊天补全（内部缓冲上游流式响应，组装为完整 JSON）
     */
    public function bufferedChatCompletions(array $payload, string $clientIp): array
    {
        $startTime = microtime(true);
        $model = $payload['model'] ?? config('apps.cmspro.freebuffproxy.default_model', 'deepseek/deepseek-v4-flash');
        $activeCount = Account::where('status', Account::STATUS_ACTIVE)->count();
        $maxRetries = max(1, min($activeCount, (int) config('apps.cmspro.freebuffproxy.max_account_retries', 3)));
        $triedAccountIds = [];

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            $account = $this->accountService->getAvailableAccount($triedAccountIds, $model);
            if (!$account) {
                $msg = $attempt === 0
                    ? '无可用 Freebuff 账号，请先在后台添加账号'
                    : '所有 Freebuff 账号对此模型均不可用（配额耗尽或认证失败），请检查账号状态或更换模型';
                return $this->errorResponse($msg, 'server_error', 503);
            }

            $triedAccountIds[] = $account->id;

            try {
                $slot = $this->slotService->acquire($account, $model);
                if (!$slot) {
                    Log::warning('[Freebuffproxy] 槽位建立失败，切换下一账号', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'attempt'    => $attempt + 1,
                    ]);
                    continue;
                }

                $runId = $this->client->startAgentRun($account->token, $account->user_id);
                if (!$runId) {
                    throw new FreebuffApiException('获取 agent runId 失败');
                }

                $clientId = (string) Str::uuid();

                $fullContent = '';
                $usage = null;
                $finishReason = null;
                $responseModel = $model;

                $stream = $this->client->startChatStream($account->token, $account->user_id, $payload, $runId, $clientId);
                $summary = $this->client->parseSseStream($stream, function ($chunk) use (&$fullContent, &$usage, &$finishReason, &$responseModel) {
                    if (isset($chunk['model'])) {
                        $responseModel = $chunk['model'];
                    }
                    if (isset($chunk['usage'])) {
                        $usage = $chunk['usage'];
                    }
                    $choices = $chunk['choices'][0] ?? null;
                    if ($choices) {
                        $delta = $choices['delta'] ?? [];
                        if (isset($delta['content'])) {
                            $fullContent .= $delta['content'];
                        }
                        if (!empty($choices['finish_reason'])) {
                            $finishReason = $choices['finish_reason'];
                        }
                    }
                });

                $usage = $summary['usage'] ?? $usage;
                $finishReason = $summary['finish_reason'] ?? $finishReason;
                $responseModel = $summary['model'] ?? $responseModel;

                $this->accountService->updateLastUsed($account);
                // 仅新建会话时消耗配额（复用槽位多轮对话不额外消耗）
                if (!empty($slot['is_new'])) {
                    $this->quotaService->consume($account, $model);
                }

                $this->logService->log([
                    'account_id'        => $account->id,
                    'model'             => $model,
                    'stream'            => 0,
                    'prompt_tokens'     => $usage['prompt_tokens'] ?? null,
                    'completion_tokens' => $usage['completion_tokens'] ?? null,
                    'total_tokens'      => $usage['total_tokens'] ?? null,
                    'duration_ms'       => (int) ((microtime(true) - $startTime) * 1000),
                    'status'            => 'success',
                    'client_ip'         => $clientIp,
                ]);

                return [
                    'id'      => $this->generateId(),
                    'object'  => 'chat.completion',
                    'created' => time(),
                    'model'   => $responseModel,
                    'choices' => [[
                        'index'         => 0,
                        'message'       => ['role' => 'assistant', 'content' => $fullContent !== '' ? $fullContent : null],
                        'finish_reason' => $finishReason ?? 'stop',
                    ]],
                    'usage' => [
                        'prompt_tokens'     => $usage['prompt_tokens'] ?? 0,
                        'completion_tokens' => $usage['completion_tokens'] ?? 0,
                        'total_tokens'      => $usage['total_tokens'] ?? 0,
                    ],
                ];

            } catch (FreebuffApiException $e) {
                $errorMsg = $e->getMessage();
                if ($e->isCreditsExhausted()) {
                    // credits 余额耗尽是账号级问题，所有账号均受影响，切换账号/模型均无效
                    Log::warning('[Freebuffproxy] 账号 credits 余额耗尽，停止重试', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'model'      => $model,
                        'error'      => $errorMsg,
                    ]);
                    $this->logService->log([
                        'account_id'    => $account->id,
                        'model'         => $model,
                        'stream'        => 0,
                        'duration_ms'   => (int) ((microtime(true) - $startTime) * 1000),
                        'status'        => 'failed',
                        'error_message' => $errorMsg,
                        'client_ip'     => $clientIp,
                    ]);
                    return $this->errorResponse('Freebuff 账号 credits 余额已耗尽，请到 https://www.codebuff.com/usage 充值后重试', 'insufficient_quota', 402);
                }
                if ($e->isQuotaExhausted()) {
                    Log::info('[Freebuffproxy] 账号+模型配额耗尽，切换下一账号', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'model'      => $model,
                        'attempt'    => $attempt + 1,
                    ]);
                    continue;
                }
                if ($e->isConnectionError() && $attempt < $maxRetries - 1) {
                    Log::warning('[Freebuffproxy] 网络连接失败，重试下一账号', [
                        'account_id' => $account->id,
                        'name'       => $account->name,
                        'attempt'    => $attempt + 1,
                        'error'      => $errorMsg,
                    ]);
                    continue;
                }
                if ($e->isAuthError()) {
                    $this->accountService->markAuthFailed($account, $errorMsg);
                    if ($attempt < $maxRetries - 1) {
                        Log::warning('[Freebuffproxy] 账号认证失败(401)，已禁用并切换下一账号', [
                            'account_id' => $account->id,
                            'name'       => $account->name,
                            'attempt'    => $attempt + 1,
                            'error'      => $errorMsg,
                        ]);
                        continue;
                    }
                    $this->logService->log([
                        'account_id'    => $account->id,
                        'model'         => $model,
                        'stream'        => 0,
                        'duration_ms'   => (int) ((microtime(true) - $startTime) * 1000),
                        'status'        => 'failed',
                        'error_message' => $errorMsg,
                        'client_ip'     => $clientIp,
                    ]);
                    return $this->errorResponse($errorMsg, 'authentication_error', 401);
                }
                if ($attempt < $maxRetries - 1) {
                    Log::warning('[Freebuffproxy] 账号调用失败，切换下一账号重试', [
                        'account_id'  => $account->id,
                        'name'        => $account->name,
                        'attempt'     => $attempt + 1,
                        'status_code' => $e->statusCode,
                        'error'       => $errorMsg,
                    ]);
                    continue;
                }
                $this->logService->log([
                    'account_id'    => $account->id,
                    'model'         => $model,
                    'stream'        => 0,
                    'duration_ms'   => (int) ((microtime(true) - $startTime) * 1000),
                    'status'        => 'failed',
                    'error_message' => $errorMsg,
                    'client_ip'     => $clientIp,
                ]);
                return $this->errorResponse($errorMsg, 'api_error', $e->statusCode ?: 502);
            }
        }

        $this->logService->log([
            'model'         => $model,
            'stream'        => 0,
            'duration_ms'   => (int) ((microtime(true) - $startTime) * 1000),
            'status'        => 'failed',
            'error_message' => '所有账号对此模型均不可用（配额耗尽或认证失败）',
            'client_ip'     => $clientIp,
        ]);
        return $this->errorResponse('所有 Freebuff 账号对此模型均不可用（配额耗尽或认证失败），请检查账号状态或更换模型', 'server_error', 503);
    }

    /**
     * 格式化 SSE data 行
     */
    protected function formatSseChunk(array $data): string
    {
        return 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
    }

    /**
     * 格式化 SSE 错误消息
     */
    protected function formatSseError(string $message, string $type = 'api_error'): string
    {
        return $this->formatSseChunk([
            'error' => [
                'message' => $message,
                'type'    => $type,
                'param'   => null,
                'code'    => null,
            ],
        ]);
    }

    /**
     * 生成 OpenAI 风格的响应 ID
     */
    protected function generateId(): string
    {
        return 'chatcmpl-' . bin2hex(random_bytes(16));
    }

    /**
     * 构造错误响应数组（非流式）
     */
    protected function errorResponse(string $message, string $type, int $code): array
    {
        return [
            'error' => [
                'message' => $message,
                'type'    => $type,
                'code'    => $code,
            ],
        ];
    }
}
