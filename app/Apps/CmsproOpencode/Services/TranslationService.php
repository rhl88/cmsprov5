<?php

namespace App\Apps\CmsproOpencode\Services;

use Illuminate\Support\Facades\Log;

class TranslationService
{
    protected const ZEN_API_URL = 'https://opencode.ai/zen/v1';

    public const ZEN_API_MODELS = [
        'deepseek-v4-flash-free',
        'mimo-v2.5-free',
        'nemotron-3-ultra-free',
        'north-mini-code-free',
        'big-pickle',
    ];

    protected LogService $logService;

    public function __construct()
    {
        $this->logService = new LogService();
    }

    /**
     * 非流式调用：原样转发上游响应
     * 返回格式：['error' => [...]] 表示错误，其他为正常响应
     */
    public function chatCompletions(array $openAIParams): array
    {
        $model = $openAIParams['model'] ?? '';
        $startTime = microtime(true);

        $result = $this->callZenApi($openAIParams);
        $elapsedMs = (int) round((microtime(true) - $startTime) * 1000);
        $ip = request()->ip() ?? '';

        // callZenApi 返回 null 表示网络/解析异常
        if ($result === null) {
            $this->logService->recordError($model, 'Zen API 返回空', $elapsedMs, $ip);
            return $this->buildErrorResponse("模型 '{$model}' 请求失败，请稍后重试", 'model_unavailable');
        }

        // 上游返回了错误（非 200 状态码），透传错误信息
        if (isset($result['_provider_error'])) {
            $httpCode = $result['_provider_error']['http_code'];
            $errorMsg = $result['_provider_error']['message'];
            unset($result['_provider_error']);
            $this->logService->recordError($model, "HTTP {$httpCode}: {$errorMsg}", $elapsedMs, $ip);
            return $result;
        }

        $tokens = $result['usage'] ?? [];
        $this->logService->recordSuccess(
            $model,
            $tokens['prompt_tokens'] ?? 0,
            $tokens['completion_tokens'] ?? 0,
            $elapsedMs,
            $ip
        );
        return $result;
    }

    /**
     * 流式调用：原样透传上游 SSE 数据
     */
    public function streamZenApi(array $openAIParams): void
    {
        $model = $openAIParams['model'] ?? '';
        $startTime = microtime(true);
        $payload = $this->buildZenPayload($openAIParams, true);

        // 流式模式下从 SSE 中解析 usage（不影响透传）
        $tokensInput = 0;
        $tokensOutput = 0;
        $buffer = '';              // SSE 消息累积缓冲区（解决 chunk 边界分割问题）
        $parsedCount = 0;          // 成功解析的 SSE 消息数
        // --- 诊断追踪：上游 SSE 格式合规性 ---
        $lastSseKeys = [];         // 最后一条 SSE 消息的字段名
        $lastSseHasUsage = false;  // 最后一条 SSE 消息是否包含 usage
        $lastSseRawJson = '';      // 最后一条 SSE 消息的原始 JSON（诊断用）
        $lastDeltaType = 'unknown'; // 最后一条 SSE 中 delta 的类型：object/array/absent
        $lastFinishReason = null;   // 最后一条 SSE 中 finish_reason 的值
        $hasFinalChunk = false;     // 是否收到过带 finish_reason 的最终 chunk
        $finalChunkRawJson = '';    // 最终 chunk（带 finish_reason）的原始 JSON
        $rawResponseBody = '';      // 上游完整响应体（非 200 时记录错误信息用）
        // --- 诊断追踪结束 ---

        $ch = curl_init(self::ZEN_API_URL . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_TIMEOUT => 120,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_WRITEFUNCTION => function ($handle, string $data) use (&$tokensInput, &$tokensOutput, &$buffer, &$parsedCount, &$lastSseKeys, &$lastSseHasUsage, &$lastSseRawJson, &$lastDeltaType, &$lastFinishReason, &$hasFinalChunk, &$finalChunkRawJson, &$rawResponseBody): int {
                // 原样透传上游 SSE 数据（保留 reasoning_content，让客户端原样传回）
                echo $data;
                flush();

                // 累积完整响应体（非 SSE 错误诊断用，最多保留 2KB）
                if (strlen($rawResponseBody) < 2048) {
                    $rawResponseBody .= $data;
                }

                // 累积到 buffer，按 SSE 协议（双换行）解析完整消息
                $buffer .= $data;
                while (($pos = strpos($buffer, "\n\n")) !== false) {
                    $message = substr($buffer, 0, $pos);
                    $buffer = substr($buffer, $pos + 2);

                    foreach (explode("\n", $message) as $line) {
                        $line = rtrim($line, "\r");
                        // 兼容 "data:" 和 "data: " 两种前缀格式
                        if (!str_starts_with($line, 'data:')) {
                            continue;
                        }
                        $jsonStr = ltrim(substr($line, 5));
                        if ($jsonStr === '' || $jsonStr === '[DONE]') {
                            continue;
                        }
                        $decoded = json_decode($jsonStr, true);
                        if (!is_array($decoded)) {
                            continue;
                        }
                        $parsedCount++;
                        $lastSseKeys = array_keys($decoded);
                        $lastSseRawJson = $jsonStr;
                        $lastSseHasUsage = isset($decoded['usage']);
                        if ($lastSseHasUsage) {
                            $tokensInput = $decoded['usage']['prompt_tokens'] ?? 0;
                            $tokensOutput = $decoded['usage']['completion_tokens'] ?? 0;
                        }
                        // 诊断：检查 choices[0].delta 的类型和 finish_reason
                        if (isset($decoded['choices'][0])) {
                            $choice = $decoded['choices'][0];
                            // delta 类型诊断
                            if (isset($choice['delta'])) {
                                $lastDeltaType = is_array($choice['delta']) && empty($choice['delta'])
                                    ? 'empty_array'
                                    : (is_array($choice['delta']) ? 'array' : gettype($choice['delta']));
                            } else {
                                $lastDeltaType = 'absent';
                            }
                            // finish_reason 追踪
                            if (array_key_exists('finish_reason', $choice)) {
                                $lastFinishReason = $choice['finish_reason'];
                                if ($choice['finish_reason'] !== null) {
                                    $hasFinalChunk = true;
                                    $finalChunkRawJson = $jsonStr;
                                }
                            }
                        }
                    }
                }

                return strlen($data);
            },
        ]);

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        $elapsedMs = (int) round((microtime(true) - $startTime) * 1000);
        $ip = $openAIParams['_ip'] ?? request()->ip() ?? '';

        // 诊断日志：仅当 debug_enabled 开启时记录，避免正常运行时写入大量日志
        if (config('apps.cmspro.opencode.debug_enabled', false)) {
            Log::info('[Opencode] 流式诊断', [
                'model' => $model,
                'elapsed_ms' => $elapsedMs,
                'http_code' => $httpCode,
                'curl_error' => $curlError,
                'tokens_input' => $tokensInput,
                'tokens_output' => $tokensOutput,
                'parsed_sse_count' => $parsedCount,
                'last_sse_has_usage' => $lastSseHasUsage,
                'last_sse_keys' => $lastSseKeys,
                'last_delta_type' => $lastDeltaType,
                'last_finish_reason' => $lastFinishReason,
                'has_final_chunk' => $hasFinalChunk,
                'last_sse_raw' => mb_substr($lastSseRawJson, 0, 500),
                'final_chunk_raw' => $hasFinalChunk ? mb_substr($finalChunkRawJson, 0, 500) : '',
                'upstream_raw' => $httpCode !== 200 ? mb_substr($rawResponseBody, 0, 2000) : '',
            ]);
        }

        if ($httpCode === 200) {
            $this->logService->recordSuccess($model, $tokensInput, $tokensOutput, $elapsedMs, $ip);
        } else {
            $this->logService->recordError($model, "HTTP {$httpCode}", $elapsedMs, $ip);
        }
    }

    /**
     * 构建上游请求参数
     * 转发标准 OpenAI 参数（含 tools/tool_choice），让上游按规范处理
     */
    protected function buildZenPayload(array $openAIParams, bool $stream): array
    {
        $payload = [
            'model' => $openAIParams['model'] ?? 'deepseek-v4-flash-free',
            'messages' => $openAIParams['messages'] ?? [],
            'stream' => $stream,
        ];
        foreach (['temperature', 'max_tokens', 'top_p', 'tools', 'tool_choice', 'stream_options'] as $key) {
            if (isset($openAIParams[$key])) {
                $payload[$key] = $openAIParams[$key];
            }
        }
        // Stream options 确保上游返回 usage 统计
        if ($stream && !isset($payload['stream_options'])) {
            $payload['stream_options'] = ['include_usage' => true];
        }

        // 显式关闭 DeepSeek V4 thinking mode，避免产生 reasoning_content
        // 否则后续请求需回传原始 reasoning_content 值，标准 OpenAI 客户端不识别此字段
        $payload['thinking'] = ['type' => 'disabled'];

        return $payload;
    }

    /**
     * 非流式调用上游 API，原样返回响应
     */
    protected function callZenApi(array $openAIParams): ?array
    {
        $payload = $this->buildZenPayload($openAIParams, false);

        try {
            $ch = curl_init(self::ZEN_API_URL . '/chat/completions');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 120,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                Log::error('[Opencode] Zen API curl error', ['error' => $curlError]);
                return null;
            }
            if ($httpCode !== 200) {
                Log::warning('[Opencode] Zen API HTTP error', ['http_code' => $httpCode, 'response' => substr($response, 0, 500)]);
                // 透传上游错误信息
                $errorBody = json_decode($response, true);
                $errorMsg = $errorBody['error']['message'] ?? "HTTP {$httpCode}";
                return [
                    'error' => [
                        'message' => 'Error from provider: ' . $errorMsg,
                        'code' => $httpCode,
                        'type' => 'provider_error',
                    ],
                    '_provider_error' => [
                        'http_code' => $httpCode,
                        'message' => $errorMsg,
                    ],
                ];
            }

            $data = json_decode($response, true);
            if (!$data || !isset($data['choices'][0]['message'])) {
                Log::error('[Opencode] Zen API unexpected response', ['response' => substr($response, 0, 500)]);
                return null;
            }

            return $data;

        } catch (\Throwable $e) {
            Log::error('[Opencode] Zen API exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    protected function buildErrorResponse(string $message, string $type = 'proxy_error'): array
    {
        return [
            'error' => [
                'message' => $message,
                'type' => $type,
                'code' => 502,
            ],
        ];
    }

    public function listModels(): array
    {
        return [
            'object' => 'list',
            'data' => array_map(fn ($id) => [
                'id' => $id,
                'object' => 'model',
                'created' => time(),
                'owned_by' => 'opencode',
            ], self::ZEN_API_MODELS),
        ];
    }
}
