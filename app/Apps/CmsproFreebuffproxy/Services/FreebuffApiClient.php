<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Psr\Http\Message\StreamInterface;

class FreebuffApiClient
{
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

    protected function apiBase(): string
    {
        return rtrim((string) config('apps.cmspro.freebuffproxy.api_base', 'https://www.codebuff.com'), '/');
    }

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
        $headers['user-agent'] = 'ai-sdk/openai-compatible/1.0/codebuff';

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

    public function parseSseStream(StreamInterface $body, ?callable $onChunk): array
    {
        $summary = ['usage' => null, 'model' => null, 'finish_reason' => null];
        $buffer = '';
        $lastDataAt = microtime(true);
        $readTimeout = (int) config('apps.cmspro.freebuffproxy.read_timeout', 600);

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

        return $summary;
    }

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
