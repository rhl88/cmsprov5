<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Http\Message\StreamInterface;

/**
 * Freebuff 上游 API 客户端
 *
 * 封装与 codebuff 上游服务的 HTTP 交互：会话管理、agent run、流式对话、SSE 解析等。
 */
class FreebuffApiClient
{
    /**
     * 创建 Guzzle 客户端
     *
     * @param bool $stream 是否启用流式响应
     */
    protected function createClient(bool $stream = false): Client
    {
        $options = [
            'timeout'         => (int) config('apps.cmspro.freebuffproxy.request_timeout', 0),
            'connect_timeout' => (int) config('apps.cmspro.freebuffproxy.connect_timeout', 10),
            'read_timeout'    => (int) config('apps.cmspro.freebuffproxy.read_timeout', 600),
            'allow_redirects' => ['strict' => true],
            'http_errors'     => true,
        ];
        if ($stream) {
            $options['stream'] = true;
        }
        return new Client($options);
    }

    /**
     * 上游 API 基础地址
     */
    protected function apiBase(): string
    {
        return rtrim((string) config('apps.cmspro.freebuffproxy.api_base', 'https://www.codebuff.com'), '/');
    }

    /**
     * 构建认证请求头
     *
     * @param string      $token  账号 token
     * @param string|null $userId 可选，模拟的 acting user id
     */
    protected function buildAuthHeaders(string $token, ?string $userId = null): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Accept'        => 'application/json',
        ];
        if ($userId) {
            $headers['x-freebuff-acting-user-id'] = $userId;
        }
        return $headers;
    }

    /**
     * 启动会话（建立槽位）
     *
     * @param string      $token              账号 token
     * @param string      $model              模型标识
     * @param string      $instanceId         实例 ID
     * @param string|null $takeoverInstanceId 可选，被占槽位时接管的目标实例 ID
     * @return array 上游返回的会话数据
     */
    public function startSession(string $token, string $model, string $instanceId, ?string $takeoverInstanceId = null): array
    {
        $url = $this->apiBase() . '/api/v1/freebuff/session';
        $headers = $this->buildAuthHeaders($token);
        $headers['x-freebuff-model'] = $model;
        $headers['x-freebuff-instance-id'] = $instanceId;
        $headers['x-freebuff-multi-session'] = '1';
        if ($takeoverInstanceId) {
            $headers['x-freebuff-takeover-instance-id'] = $takeoverInstanceId;
        }

        try {
            $client = $this->createClient();
            $response = $client->post($url, ['headers' => $headers]);
            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);
            if (!is_array($data)) {
                throw new FreebuffApiException('启动会话返回非 JSON', $response->getStatusCode(), $body);
            }
            return $data;
        } catch (RequestException | ConnectException $e) {
            throw $this->wrapException($e, '启动会话失败');
        }
    }

    /**
     * 查询会话状态
     *
     * @return array 上游返回的会话状态数据
     */
    public function getSessionStatus(string $token): array
    {
        $url = $this->apiBase() . '/api/v1/freebuff/session';
        $headers = $this->buildAuthHeaders($token);
        $headers['x-freebuff-multi-session'] = '1';
        $headers['x-freebuff-include-unused-rate-limits'] = '1';

        try {
            $client = $this->createClient();
            $response = $client->get($url, ['headers' => $headers]);
            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);
            if (!is_array($data)) {
                throw new FreebuffApiException('查询会话状态返回非 JSON', $response->getStatusCode(), $body);
            }
            return $data;
        } catch (RequestException | ConnectException $e) {
            throw $this->wrapException($e, '查询会话状态失败');
        }
    }

    /**
     * 释放会话（释放槽位）
     *
     * @return bool 是否释放成功
     */
    public function releaseSession(string $token, string $instanceId): bool
    {
        $url = $this->apiBase() . '/api/v1/freebuff/session';
        $headers = $this->buildAuthHeaders($token);
        $headers['x-freebuff-instance-id'] = $instanceId;
        $headers['x-freebuff-multi-session'] = '1';

        try {
            $client = $this->createClient();
            $response = $client->delete($url, ['headers' => $headers]);
            return $response->getStatusCode() < 400;
        } catch (RequestException | ConnectException $e) {
            Log::warning('[Freebuffproxy] 释放会话失败', [
                'instance_id' => $instanceId,
                'error'       => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 启动 agent run，获取 runId
     *
     * @param string      $token   账号 token
     * @param string|null $userId  可选，模拟的 acting user id
     * @param string      $agentId agent 标识
     * @return string|null 成功返回 runId，失败返回 null
     */
    public function startAgentRun(string $token, ?string $userId = null, string $agentId = 'base-chat'): ?string
    {
        $url = $this->apiBase() . '/api/v1/agent-runs';
        $payload = [
            'action'         => 'START',
            'agentId'        => $agentId,
            'ancestorRunIds' => [],
        ];

        try {
            $client = $this->createClient();
            $response = $client->post($url, [
                'headers' => $this->buildAuthHeaders($token, $userId),
                'json'    => $payload,
            ]);
            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);
            return is_array($data) ? ($data['runId'] ?? null) : null;
        } catch (RequestException | ConnectException $e) {
            throw $this->wrapException($e, '获取 agent runId 失败');
        }
    }

    /**
     * 发起流式对话请求
     *
     * @param string      $token    账号 token
     * @param string|null $userId   可选，模拟的 acting user id
     * @param array       $payload  对话请求体
     * @param string      $runId    agent run id
     * @param string      $clientId 客户端 id
     * @return StreamInterface 响应流
     */
    public function startChatStream(string $token, ?string $userId, array $payload, string $runId, string $clientId): StreamInterface
    {
        $url = $this->apiBase() . '/api/v1/chat/completions';
        $payload['stream'] = true;
        $payload['codebuff_metadata'] = [
            'run_id'    => $runId,
            'client_id' => $clientId,
        ];

        $headers = $this->buildAuthHeaders($token, $userId);
        $headers['Content-Type'] = 'application/json';
        $headers['user-agent'] = (string) config('apps.cmspro.freebuffproxy.user_agent', 'ai-sdk/openai-compatible/1.0/codebuff');

        try {
            $client = $this->createClient(true);
            $response = $client->post($url, [
                'headers' => $headers,
                'json'    => $payload,
            ]);
            return $response->getBody();
        } catch (RequestException | ConnectException $e) {
            throw $this->wrapException($e, '调用 chat/completions 失败');
        }
    }

    /**
     * 解析 SSE 流
     *
     * 逐块读取响应流，按行解析 data 事件并回调。流读取异常会被包装为连接错误异常，
     * 交由上层切换账号重试。
     *
     * @param StreamInterface $body    响应流
     * @param callable|null   $onChunk 每解析到一条 data 数据时的回调
     * @return array 汇总信息：usage、model、finish_reason
     */
    public function parseSseStream(StreamInterface $body, ?callable $onChunk): array
    {
        $summary = ['usage' => null, 'model' => null, 'finish_reason' => null];
        $buffer = '';
        $lastDataAt = microtime(true);
        $readTimeout = (int) config('apps.cmspro.freebuffproxy.read_timeout', 600);

        try {
            while (!$body->eof()) {
                if (connection_aborted()) {
                    break;
                }

                $chunk = $body->read(1024);
                if ($chunk === '' || $chunk === false) {
                    if (microtime(true) - $lastDataAt > $readTimeout) {
                        Log::warning('[Freebuffproxy] SSE 流读超时，连接可能半开，提前结束', [
                            'read_timeout' => $readTimeout,
                        ]);
                        break;
                    }
                    usleep(10000);
                    continue;
                }

                $lastDataAt = microtime(true);
                $buffer .= $chunk;

                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 1);
                    $line = trim($line);

                    if ($line === '' || strpos($line, ':') === 0) {
                        continue;
                    }
                    if (strpos($line, 'data: ') !== 0) {
                        continue;
                    }

                    $json = substr($line, 6);
                    if ($json === '[DONE]') {
                        continue;
                    }

                    $decoded = json_decode($json, true);
                    if (!is_array($decoded)) {
                        Log::warning('[Freebuffproxy] SSE 数据行 JSON 解码失败', [
                            'line' => Str::limit($json, 200),
                        ]);
                        continue;
                    }

                    if (isset($decoded['model'])) {
                        $summary['model'] = $decoded['model'];
                    }
                    if (isset($decoded['usage'])) {
                        $summary['usage'] = $decoded['usage'];
                    }
                    $choices = $decoded['choices'][0] ?? null;
                    if ($choices && isset($choices['finish_reason']) && $choices['finish_reason']) {
                        $summary['finish_reason'] = $choices['finish_reason'];
                    }

                    if ($onChunk) {
                        $onChunk($decoded);
                    }
                }
            }
        } catch (\Throwable $e) {
            // 上游连接中断/重置：包装为连接错误异常，交由上层切换账号重试
            Log::warning('[Freebuffproxy] SSE 流读取异常', ['error' => $e->getMessage()]);
            throw (new FreebuffApiException('SSE 流读取中断：' . $e->getMessage(), 0, null, $e))->markAsConnectionError();
        }

        return $summary;
    }

    /**
     * 查询账号 streak 信息
     *
     * @return array|null 成功返回 streak 数据，失败返回 null
     */
    public function getStreak(string $token): ?array
    {
        $url = $this->apiBase() . '/api/v1/freebuff/streak';

        try {
            $client = $this->createClient();
            $response = $client->get($url, ['headers' => $this->buildAuthHeaders($token)]);
            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);
            if (!is_array($data)) {
                return null;
            }
            return [
                'streak'        => (int) ($data['streak'] ?? 0),
                'todayUsed'     => (bool) ($data['todayUsed'] ?? false),
                'lastUsageDate' => $data['lastUsageDate'] ?? null,
                'timeZone'      => $data['timeZone'] ?? 'America/Los_Angeles',
            ];
        } catch (RequestException | ConnectException $e) {
            Log::warning('[Freebuffproxy] 查询 streak 失败', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 获取账号可用的模型列表
     *
     * 从会话状态接口的 rateLimitsByModel 提取模型 ID 列表（含配额信息）。
     * 该接口返回的 rateLimitsByModel 键即为可用模型 ID（如 deepseek/deepseek-v4-flash）。
     *
     * @return array 模型列表（每项含 model_id、limit、recentCount、resetAt）
     * @throws FreebuffApiException
     */
    public function getModels(string $token): array
    {
        $status = $this->getSessionStatus($token);
        $rateLimits = $status['rateLimitsByModel'] ?? [];

        $models = [];
        foreach ($rateLimits as $modelId => $quota) {
            if (!is_string($modelId) || $modelId === '') {
                continue;
            }
            $models[] = [
                'model_id'    => $modelId,
                'limit'       => (int) ($quota['limit'] ?? 0),
                'recentCount' => (int) ($quota['recentCount'] ?? 0),
                'resetAt'     => $quota['resetAt'] ?? null,
            ];
        }

        return $models;
    }

    /**
     * 将 Guzzle 异常包装为 FreebuffApiException
     *
     * @param RequestException|ConnectException $e      原始异常
     * @param string                            $prefix 错误前缀
     */
    protected function wrapException(RequestException | ConnectException $e, string $prefix): FreebuffApiException
    {
        if ($e instanceof ConnectException) {
            $message = $prefix . '：网络连接失败（' . $e->getMessage() . '）';
            return (new FreebuffApiException($message, 0, null, $e))->markAsConnectionError();
        }

        $response = $e->getResponse();
        $statusCode = $response ? $response->getStatusCode() : 0;
        $body = '';
        if ($response) {
            $body = $response->getBody()->getContents();
        }

        $errorMessage = $prefix;
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            if (isset($decoded['message']) && is_string($decoded['message'])) {
                $errorMessage .= '：' . $decoded['message'];
            } elseif (isset($decoded['error']) && is_string($decoded['error'])) {
                $errorMessage .= '：' . $decoded['error'];
            } else {
                $errorMessage .= ': ' . $body;
            }
        } elseif ($body) {
            $errorMessage .= ': ' . $body;
        }

        return new FreebuffApiException($errorMessage, $statusCode, $body, $e);
    }
}
