<?php

namespace App\Apps\CmsproDeepseek2api\Controllers\Proxy;

use App\Apps\CmsproDeepseek2api\Models\Log;
use App\Apps\CmsproDeepseek2api\Services\DeepSeekService;
use App\Apps\CmsproDeepseek2api\Services\LoginManager;
use App\Apps\CmsproDeepseek2api\Services\TokenManager;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log as LaravelLog;
use Illuminate\Support\Str;

/**
 * DeepSeek2API 代理控制器
 *
 * 暴露兼容 OpenAI 格式的对外接口：
 *  - POST /api/deepseek/v1/chat/completions
 *  - GET  /api/deepseek/v1/models
 *  - GET  /api/deepseek/v1/dashboard/billing/usage
 *
 * 客户端通过 Authorization: Bearer <api_key> 进行鉴权。
 */
class Deepseek2apiController extends Controller
{
    protected DeepSeekService $service;
    protected LoginManager $loginManager;
    protected TokenManager $tokenManager;

    public function __construct()
    {
        $this->service = new DeepSeekService();
        $this->loginManager = new LoginManager();
        $this->tokenManager = new TokenManager();
    }

    /**
     * 对话补全 — 支持 stream / 非 stream
     */
    public function chatCompletions(Request $request)
    {
        $apiKey = $request->bearerToken();
        if (!$this->validateApiKey($apiKey)) {
            LaravelLog::warning('DeepSeek2API 调用鉴权失败', [
                'ip' => $request->ip(),
                'has_token' => !empty($apiKey),
            ]);
            return $this->errorResponse('无效的API密钥', 'auth_error', 401);
        }

        $params = $request->input();
        if (empty($params['model'])) {
            return $this->errorResponse('model参数不能为空', 'invalid_request', 400);
        }
        if (empty($params['messages']) || !is_array($params['messages'])) {
            return $this->errorResponse('messages参数不能为空', 'invalid_request', 400);
        }

        $isStream = !empty($params['stream']);
        $startTime = microtime(true);
        $requestId = Str::uuid()->toString();
        $clientIp = $request->ip() ?? '';

        try {
            $userToken = $this->service->ensureValidToken($this->loginManager, $this->tokenManager);

            if ($isStream) {
                return $this->handleStreamResponse($params, $userToken, $requestId, $startTime, $clientIp);
            }

            $result = $this->service->chatCompletions($params, $userToken, $clientIp);
            $duration = (int) ((microtime(true) - $startTime) * 1000);
            $this->recordLog(
                $requestId,
                $params['model'],
                1,
                0,
                $result['usage'] ?? null,
                $duration,
                null,
                $clientIp
            );

            return response()->json($result);
        } catch (\Throwable $e) {
            $duration = (int) ((microtime(true) - $startTime) * 1000);
            $this->recordLog(
                $requestId,
                $params['model'] ?? 'unknown',
                0,
                $isStream ? 1 : 0,
                null,
                $duration,
                $e->getMessage(),
                $clientIp
            );

            LaravelLog::error('DeepSeek2API chatCompletions 失败', [
                'request_id' => $requestId,
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);

            $statusCode = $this->mapExceptionCode($e->getCode());
            $type = match ($statusCode) {
                401 => 'auth_error',
                403 => 'permission_denied',
                404 => 'not_found',
                429 => 'rate_limit',
                503 => 'service_unavailable',
                default => 'proxy_error',
            };

            return $this->errorResponse($e->getMessage(), $type, $statusCode);
        }
    }

    /**
     * 模型列表 — OpenAI 兼容格式
     */
    public function models(Request $request)
    {
        try {
            $userToken = $this->service->ensureValidToken($this->loginManager, $this->tokenManager);
            $models = $this->service->getModels($userToken);

            $formatted = [];
            foreach ($models as $m) {
                $formatted[] = [
                    'id' => $m['id'] ?? $m['name'] ?? '',
                    'object' => 'model',
                    'created' => time(),
                    'owned_by' => 'deepseek',
                    'type' => $m['type'] ?? 'chat',
                    'name' => $m['name'] ?? '',
                ];
            }

            return response()->json([
                'object' => 'list',
                'data' => $formatted,
            ]);
        } catch (\Throwable $e) {
            return $this->errorResponse($e->getMessage(), 'proxy_error', $this->mapExceptionCode($e->getCode()));
        }
    }

    /**
     * 兼容 OpenAI Dashboard 计费查询
     */
    public function billingUsage(Request $request)
    {
        return response()->json([
            'object' => 'list',
            'data' => [],
        ]);
    }

    /**
     * 校验 API Key — 留空表示不鉴权
     */
    protected function validateApiKey(?string $apiKey): bool
    {
        $configKey = $this->getConfig('api_key', '');
        if (empty($configKey)) {
            return true;
        }

        try {
            $decryptedKey = \Illuminate\Support\Facades\Crypt::decryptString($configKey);
            return hash_equals($decryptedKey, (string) $apiKey);
        } catch (\Throwable $e) {
            // 兼容历史明文配置
            return hash_equals($configKey, (string) $apiKey);
        }
    }

    /**
     * 流式响应 — 逐块输出 SSE
     */
    protected function handleStreamResponse(array $params, string $userToken, string $requestId, float $startTime, string $clientIp)
    {
        $model = $params['model'];
        $errorMessage = null;
        $usage = null;

        $responseId = 'chatcmpl-' . time();

        return response()->stream(function () use ($params, $userToken, &$errorMessage, &$usage, $requestId, $model, $startTime, $clientIp, $responseId) {
            // 关闭 PHP 输出缓冲层，确保 SSE 数据即时发送
            // PHP-FPM 默认 output_buffering=4096，会缓冲小块数据（如 keep-alive chunk 约 150 字节），
            // 导致客户端在等待期间收不到任何数据，触发超时重试
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            // 立即发送 OpenAI 格式的初始 chunk，让客户端确认连接已建立
            echo 'data: ' . json_encode([
                'id' => $responseId,
                'object' => 'chat.completion.chunk',
                'created' => time(),
                'model' => $model,
                'choices' => [[
                    'delta' => ['role' => 'assistant'],
                    'finish_reason' => null,
                    'index' => 0,
                ]],
            ]) . "\n\n";
            flush();

            try {
                $generator = $this->service->chatCompletionsStream($params, $userToken, $responseId, $clientIp);

                foreach ($generator as $chunk) {
                    if (preg_match('/"usage"\s*:\s*\{(.+?)\}/', $chunk, $m)) {
                        $usageObj = json_decode('{' . $m[1] . '}', true);
                        if (is_array($usageObj)) {
                            $usage = $usageObj;
                        }
                    }
                    echo $chunk;
                    flush();
                }
            } catch (\Throwable $e) {
                $errorMessage = $e->getMessage();
                echo 'data: ' . json_encode([
                    'error' => ['message' => $errorMessage, 'type' => 'proxy_error', 'code' => 503],
                ]) . "\n\n";
                echo 'data: [DONE]' . "\n\n";
                flush();
            }

            $duration = (int) ((microtime(true) - $startTime) * 1000);
            $this->recordLog($requestId, $model, $errorMessage ? 0 : 1, 1, $usage, $duration, $errorMessage, $clientIp);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * 写入调用日志
     */
    protected function recordLog(string $requestId, string $model, int $status, int $isStream, ?array $usage, int $durationMs, ?string $errorMessage, string $clientIp): void
    {
        try {
            Log::create([
                'request_id' => $requestId,
                'model' => $model,
                'is_stream' => $isStream,
                'prompt_tokens' => $usage['prompt_tokens'] ?? null,
                'completion_tokens' => $usage['completion_tokens'] ?? null,
                'total_tokens' => $usage['total_tokens'] ?? null,
                'duration_ms' => $durationMs,
                'status' => $status,
                'error_message' => $errorMessage,
                'client_ip' => $clientIp,
            ]);
        } catch (\Throwable $e) {
            LaravelLog::error('DeepSeek2API 日志记录失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 把异常 code 映射为 HTTP 状态码
     */
    protected function mapExceptionCode(int|string $code): int
    {
        $code = (int) $code;
        return match ($code) {
            401, 403, 404, 429 => $code,
            500, 502, 503, 504 => 503,
            default => 500,
        };
    }

    /**
     * 统一的错误响应格式（OpenAI 兼容）
     */
    protected function errorResponse(string $message, string $type, int $statusCode)
    {
        return response()->json([
            'error' => [
                'message' => $message,
                'type' => $type,
                'code' => $statusCode,
            ],
        ], $statusCode);
    }

    protected function getConfig(string $name, mixed $default = null): mixed
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_deepseek2api_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
