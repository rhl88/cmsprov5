<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Adapters\AnthropicAdapter;
use App\Apps\CmsproAiproxy\Adapters\BaseAdapter;
use App\Apps\CmsproAiproxy\Adapters\GeminiAdapter;
use App\Apps\CmsproAiproxy\Adapters\OpenAICompatibleAdapter;
use App\Apps\CmsproAiproxy\Models\ApiKey;
use App\Apps\CmsproAiproxy\Models\Group;
use App\Apps\CmsproAiproxy\Services\AbilityService;
use App\Apps\CmsproAiproxy\Services\CircuitBreakerService;
use App\Apps\CmsproAiproxy\Services\ProtocolResolverService;
use App\Apps\CmsproAiproxy\Support\Canonical\CanonicalStreamEvent;
use App\Apps\CmsproAiproxy\Support\Canonical\StreamFormatter;
use App\Apps\CmsproAiproxy\Models\Category;
use App\Apps\CmsproAiproxy\Models\Channel;
use App\Apps\CmsproAiproxy\Models\Log;
use App\Apps\CmsproAiproxy\Models\ModelMapping;
use App\Apps\CmsproAiproxy\Services\ApiKeyQuotaService;
use App\Apps\CmsproAiproxy\Services\QuotaService;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log as LaravelLog;
use Illuminate\Support\Str;

class ProxyService
{
    /**
     * 处理Chat补全请求（含降级逻辑）
     */
    public function chatCompletions(array $params, string $clientIp, ?ApiKey $apiKey = null): mixed
    {
        $model = $params['model'] ?? '';
        $isStream = $params['stream'] ?? false;
        $startTime = microtime(true);
        $requestId = Str::uuid()->toString();

        // 获取 API Key 的分组，用于 Ability 路由
        $group = $apiKey ? ($apiKey->group_name ?? 'default') : 'default';

        // 获取分组倍率
        $quotaMultiplier = $this->getGroupMultiplier($group);

        // 尝试 Ability 表路由
        $abilityService = app(AbilityService::class);
        $channel = $abilityService->getChannel($group, $model, 0);

        if ($channel) {
            // 使用 Ability 路由找到的渠道，构建单条映射集合
            $mapping = new ModelMapping([
                'category_id' => 0,
                'channel_id' => $channel->id,
                'actual_model' => $model,
                'priority' => $channel->priority,
                'status' => 1,
            ]);
            $mapping->setRelation('channel', $channel);
            $mapping->setRelation('category', null);
            $mappings = collect([$mapping]);

            // 多 Key 模式：选择具体 Key 并注入到 channel 对象
            $channelKeyService = app(\App\Apps\CmsproAiproxy\Services\ChannelKeyService::class);
            [$apiKeyValue, , $keyError] = $channelKeyService->getNextEnabledKey($channel);
            if (!$keyError && !empty($apiKeyValue)) {
                // 直接注入到 channel 的原始属性，避免触发加密存取器
                $channel->attributes['api_key'] = $apiKeyValue;
            }
        } else {
            // 兜底：使用原有的 resolveMappings
            $mappings = $this->resolveMappings($model);
        }

        // 密钥分类权限检查
        if ($apiKey) {
            $mappings = $mappings->filter(function ($mapping) use ($apiKey) {
                $categoryId = $mapping->category_id;
                if ($categoryId && !$apiKey->isCategoryAllowed($categoryId)) {
                    return false;
                }
                return true;
            });

            if ($mappings->isEmpty()) {
                return $this->errorResponse('permission_denied', '该密钥无权访问模型 ' . $model, 403);
            }
        }

        if ($mappings->isEmpty()) {
            return $this->errorResponse('model_not_found', "模型 '{$model}' 没有可用的渠道映射", 404);
        }

        $maxFallback = $this->getConfig('max_fallback_channels', 3);
        $attempted = 0;
        $lastError = null;
        $isFallback = false;
        $circuitBreaker = app(CircuitBreakerService::class);

        foreach ($mappings as $mapping) {
            if ($attempted >= $maxFallback) {
                break;
            }

            $channel = $mapping->channel;
            if (!$channel || $channel->status !== 1) {
                continue;
            }

            // 熔断检查
            if (!$circuitBreaker->isAvailable($channel)) {
                continue;
            }

            $attempted++;

            // 密钥额度检查
            if ($apiKey) {
                $apiKeyQuotaService = new ApiKeyQuotaService();
                $apiKeyQuotaResult = $apiKeyQuotaService->checkQuota($apiKey->id, 'requests');
                if (!$apiKeyQuotaResult['allowed']) {
                    return $this->errorResponse('quota_exceeded', $apiKeyQuotaResult['reason'], 429);
                }
            }

            // 检查配额
            $quotaService = new QuotaService();
            $quotaResult = $quotaService->checkQuota($channel->id, $mapping->actual_model, 'requests');

            if (!$quotaResult['allowed']) {
                LaravelLog::warning('AI代理配额不足', [
                    'model' => $model,
                    'channel' => $channel->name,
                    'actual_model' => $mapping->actual_model,
                    'reason' => $quotaResult['reason'],
                ]);
                $lastError = new \RuntimeException($quotaResult['reason']);
                $isFallback = true;
                continue;
            }

            try {
                $adapter = $this->createAdapter($channel);
                $params['model'] = $mapping->actual_model;

                if ($isStream) {
                    // 请求API返回流式usage数据
                    $params['stream_options'] = ['include_usage' => true];

                    try {
                        return $this->handleStreamResponse($adapter, $params, $requestId, $mapping, $model, $clientIp, $startTime, $isFallback, $apiKey, $quotaMultiplier);
                    } catch (\Throwable $e) {
                        // 流式连接建立失败（网络/鉴权等），降级到下一个渠道
                        $duration = (int) ((microtime(true) - $startTime) * 1000);
                        $circuitBreaker->recordAttempt($channel, false);
                        $this->recordLog($requestId, $channel, $model, $mapping->actual_model, $mapping->category, 0, 1, null, $duration, false, $e->getMessage(), $clientIp, $apiKey?->id, $quotaMultiplier);
                        $lastError = $e;
                        $isFallback = true;
                        LaravelLog::warning('AI代理流式请求建立失败，尝试降级', [
                            'model' => $model,
                            'channel' => $channel->name,
                            'error' => $e->getMessage(),
                        ]);
                        continue;
                    }
                }

                $result = $adapter->chatCompletions($params);
                $duration = (int) ((microtime(true) - $startTime) * 1000);

                // 记录熔断成功
                $circuitBreaker->recordAttempt($channel, true);

                // 消费配额
                $tokensUsed = 0;
                if (isset($result['usage'])) {
                    $tokensUsed = ($result['usage']['prompt_tokens'] ?? 0) + ($result['usage']['completion_tokens'] ?? 0);
                }
                $quotaService->consumeQuota($channel->id, $mapping->actual_model, 'requests');
                if ($tokensUsed > 0) {
                    $quotaService->consumeQuota($channel->id, $mapping->actual_model, 'tokens', $tokensUsed);
                }

                // 消费密钥额度（应用分组倍率）
                if ($apiKey) {
                    $apiKeyQuotaService = new ApiKeyQuotaService();
                    $apiKeyQuotaService->consumeQuota($apiKey->id, 'requests');
                    if ($tokensUsed > 0) {
                        $billedTokens = (int) ceil($tokensUsed * $quotaMultiplier);
                        $apiKeyQuotaService->consumeQuota($apiKey->id, 'tokens', $billedTokens);
                    }
                }

                $this->recordLog($requestId, $channel, $model, $mapping->actual_model, $mapping->category, 1, $isStream, $result['usage'] ?? null, $duration, $isFallback, null, $clientIp, $apiKey?->id, $quotaMultiplier);

                return response()->json($result);
            } catch (\Throwable $e) {
                $duration = (int) ((microtime(true) - $startTime) * 1000);
                $shouldFallback = $this->shouldFallback($e);

                // 记录熔断失败
                $circuitBreaker->recordAttempt($channel, false);

                $this->recordLog($requestId, $channel, $model, $mapping->actual_model, $mapping->category, 0, $isStream, null, $duration, false, $e->getMessage(), $clientIp, $apiKey?->id, $quotaMultiplier);

                if (!$shouldFallback) {
                    return $this->errorFromException($e);
                }

                $lastError = $e;
                $isFallback = true;
                LaravelLog::warning('AI代理降级', [
                    'model' => $model,
                    'channel' => $channel->name,
                    'error' => $e->getMessage(),
                ]);
                continue;
            }
        }

        return $this->errorResponse('all_channels_failed', '所有渠道均不可用: ' . ($lastError?->getMessage() ?? '未知错误'), 503);
    }

    /**
     * 获取可用模型列表
     */
    public function listModels(): array
    {
        $categories = Category::where('status', 1)
            ->with(['mappings' => function ($query) {
                $query->where('status', 1)
                    ->whereHas('channel', function ($q) {
                        $q->where('status', 1);
                    })
                    ->with('channel');
            }])
            ->orderBy('sort')
            ->get();

        $models = [];
        foreach ($categories as $category) {
            $models[] = [
                'id' => $category->alias,
                'object' => 'model',
                'created' => time(),
                'owned_by' => 'aiproxy',
                'type' => $category->model_type,
                'name' => $category->name,
                'description' => $category->description,
                'channels_count' => $category->mappings->count(),
            ];
        }

        return [
            'object' => 'list',
            'data' => $models,
        ];
    }

    /**
     * 解析模型对应的渠道映射
     */
    protected function resolveMappings(string $model)
    {
        // 1. 按分类别名查找
        $category = Category::where('alias', $model)->where('status', 1)->first();

        if ($category) {
            return ModelMapping::where('category_id', $category->id)
                ->where('status', 1)
                ->whereHas('channel', function ($q) {
                    $q->where('status', 1);
                })
                ->with('channel')
                ->orderBy('priority')
                ->get();
        }

        // 2. 按渠道中具体模型名查找
        $channels = Channel::where('status', 1)->orderBy('priority')->get();
        $mappings = collect();

        foreach ($channels as $channel) {
            $models = $channel->models ?? [];
            foreach ($models as $modelItem) {
                if (($modelItem['name'] ?? '') === $model) {
                    $mapping = new ModelMapping([
                        'category_id' => 0,
                        'channel_id' => $channel->id,
                        'actual_model' => $model,
                        'priority' => $channel->priority,
                        'status' => 1,
                    ]);
                    $mapping->setRelation('channel', $channel);
                    $mappings->push($mapping);
                }
            }
        }

        return $mappings;
    }

    /**
     * 创建适配器实例（使用协议解析服务）
     */
    protected function createAdapter(Channel $channel): BaseAdapter
    {
        $resolver = new ProtocolResolverService();
        $protocolCode = $resolver->resolveUpstreamProtocolCode($channel);

        return match ($protocolCode) {
            'gemini' => new GeminiAdapter($channel),
            'anthropic' => new AnthropicAdapter($channel),
            default => new OpenAICompatibleAdapter($channel),
        };
    }

    /**
     * 处理流式响应
     */
    protected function handleStreamResponse(AnthropicAdapter|GeminiAdapter|OpenAICompatibleAdapter $adapter, array $params, string $requestId, ModelMapping $mapping, string $model, string $clientIp, float $startTime, bool $isFallback, ?ApiKey $apiKey = null, float $quotaMultiplier = 1.0)
    {
        $channel = $mapping->channel;
        $quotaService = new QuotaService();
        $errorMessage = null;
        $usage = null;
        $clientProtocol = $params['client_protocol'] ?? 'openai.chat_completions';

        // 建立流式连接（连接/鉴权失败会抛出异常，触发上层降级）
        try {
            $generator = $adapter->chatCompletionsStream($params);
        } catch (\Throwable $e) {
            // 流式连接建立失败，抛出异常由 chatCompletions 降级循环处理
            throw $e;
        }

        return response()->stream(function () use ($generator, $requestId, $channel, $model, $mapping, $clientIp, $startTime, $isFallback, $quotaService, $apiKey, $clientProtocol, $quotaMultiplier, &$errorMessage, &$usage) {
            // 关闭所有 PHP 输出缓冲层，确保 SSE 数据即时发送
            // PHP-FPM 默认 output_buffering=4096，会缓冲小块 SSE 数据，
            // 导致客户端在等待期间收不到任何字节，触发超时重试
            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            // 流事件格式化器实例化到循环外，保持 lastId/lastModel 状态用于构造最终 chunk
            $formatter = new StreamFormatter();

            // 立即发送按客户端协议格式化的初始 chunk，让客户端确认连接已建立
            // 避免上游首字节延迟较高时客户端超时重试
            // 上游的 message_start 事件会在主循环中被跳过，避免重复（Anthropic 协议要求 message_start 只发一次）
            $initialEvent = CanonicalStreamEvent::messageStart($requestId, $model);
            foreach ($this->formatStreamEvent($formatter, $initialEvent, $clientProtocol) as $line) {
                echo $line;
                flush();
            }

            try {
                foreach ($generator as $chunk) {
                    // 兼容旧格式：原始 SSE 字符串直接输出
                    if (is_string($chunk)) {
                        echo $chunk;
                        flush();

                        if ($usage === null && preg_match('/"usage"\s*:\s*\{/', $chunk)) {
                            if (preg_match('/"usage"\s*:\s*\{[^}]*"prompt_tokens"\s*:\s*(\d+)[^}]*"completion_tokens"\s*:\s*(\d+)[^}]*"total_tokens"\s*:\s*(\d+)/', $chunk, $matches)) {
                                $usage = [
                                    'prompt_tokens' => (int) $matches[1],
                                    'completion_tokens' => (int) $matches[2],
                                    'total_tokens' => (int) $matches[3],
                                ];
                            }
                        }
                        continue;
                    }

                    // 新格式：统一流事件 → 按入站协议格式化
                    if ($chunk instanceof CanonicalStreamEvent) {
                        // 跳过上游的 message_start 事件，初始 chunk 已在闭包起始发送
                        // Anthropic 协议要求 message_start 只能出现一次，重复会破坏流
                        if ($chunk->type === 'message_start') {
                            continue;
                        }

                        $output = $this->formatStreamEvent($formatter, $chunk, $clientProtocol);
                        foreach ($output as $line) {
                            echo $line;
                            flush();
                        }

                        if ($chunk->type === 'usage') {
                            $usage = [
                                'prompt_tokens' => $chunk->data['prompt_tokens'],
                                'completion_tokens' => $chunk->data['completion_tokens'],
                                'total_tokens' => $chunk->data['total_tokens'],
                            ];
                        }
                    }
                }
            } catch (\Throwable $e) {
                $errorMessage = $e->getMessage();
                echo 'data: ' . json_encode(['error' => ['message' => $errorMessage, 'type' => 'proxy_error', 'code' => 503]]) . "\n\n";
                echo 'data: [DONE]' . "\n\n";
                flush();
            }

            $duration = (int) ((microtime(true) - $startTime) * 1000);

            if ($errorMessage) {
                // 流式请求失败，记录失败日志
                $this->recordLog($requestId, $channel, $model, $mapping->actual_model, $mapping->category, 0, 1, null, $duration, $isFallback, $errorMessage, $clientIp, $apiKey?->id, $quotaMultiplier);
            } else {
                // 消费配额
                $tokensUsed = $usage['total_tokens'] ?? 0;
                $quotaService->consumeQuota($channel->id, $mapping->actual_model, 'requests');
                if ($tokensUsed > 0) {
                    $quotaService->consumeQuota($channel->id, $mapping->actual_model, 'tokens', $tokensUsed);
                }

                // 消费密钥额度（应用分组倍率）
                if ($apiKey) {
                    $apiKeyQuotaService = new ApiKeyQuotaService();
                    $apiKeyQuotaService->consumeQuota($apiKey->id, 'requests');
                    if ($tokensUsed > 0) {
                        $billedTokens = (int) ceil($tokensUsed * $quotaMultiplier);
                        $apiKeyQuotaService->consumeQuota($apiKey->id, 'tokens', $billedTokens);
                    }
                }

                // 记录日志（含解析到的usage数据）
                $this->recordLog($requestId, $channel, $model, $mapping->actual_model, $mapping->category, 1, 1, $usage, $duration, $isFallback, null, $clientIp, $apiKey?->id, $quotaMultiplier);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * 根据入站协议选流事件格式化器
     */
    protected function formatStreamEvent(StreamFormatter $formatter, CanonicalStreamEvent $event, string $clientProtocol): \Generator
    {
        return match ($clientProtocol) {
            'gemini.generate_content' => $formatter->toGemini([$event]),
            'anthropic.messages' => $formatter->toAnthropic([$event]),
            default => $formatter->toOpenAI([$event]),
        };
    }

    /**
     * 判断是否应降级
     */
    protected function shouldFallback(\Throwable $e): bool
    {
        if ($e instanceof \GuzzleHttp\Exception\ClientException) {
            $code = $e->getResponse()->getStatusCode();
            // 400 是请求本身的问题（参数格式错误等），换渠道同样会失败，不降级
            // 401 渠道鉴权失败、403 渠道权限不足、404 渠道模型不存在、429 渠道限流 → 均应降级
            return $code !== 400;
        }

        // 服务端错误(5xx)、连接超时等 → 降级
        return true;
    }

    /**
     * 记录调用日志
     */
    protected function recordLog(string $requestId, Channel $channel, string $model, string $actualModel, ?Category $category, int $status, int $isStream, ?array $usage, int $durationMs, bool $isFallback, ?string $errorMessage, string $clientIp, ?int $apiKeyId = null, float $quotaMultiplier = 1.0): void
    {
        if (!$this->getConfig('enable_stats', 1)) {
            return;
        }

        try {
            Log::create([
                'request_id' => $requestId,
                'channel_id' => $channel->id,
                'channel_name' => $channel->name,
                'api_key_id' => $apiKeyId,
                'model' => $model,
                'model_type' => $category?->model_type,
                'actual_model' => $actualModel,
                'is_stream' => $isStream,
                'prompt_tokens' => $usage['prompt_tokens'] ?? null,
                'completion_tokens' => $usage['completion_tokens'] ?? null,
                'total_tokens' => $usage['total_tokens'] ?? null,
                'duration_ms' => $durationMs,
                'status' => $isFallback && $status === 1 ? 2 : $status,
                'error_message' => $errorMessage,
                'client_ip' => $clientIp,
            ]);
        } catch (\Throwable $e) {
            LaravelLog::error('AI代理日志记录失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 验证API密钥
     */
    public function validateGlobalApiKey(?string $apiKey): bool
    {
        $configKey = $this->getConfig('api_key', '');
        if (empty($configKey)) {
            return true;
        }
        return $configKey === $apiKey;
    }

    /**
     * 从异常生成错误响应
     */
    protected function errorFromException(\Throwable $e): \Illuminate\Http\JsonResponse
    {
        $code = 500;
        $message = $e->getMessage();

        if ($e instanceof \GuzzleHttp\Exception\ClientException) {
            $code = $e->getResponse()->getStatusCode();
            $body = json_decode($e->getResponse()->getBody()->getContents(), true);
            $message = $body['error']['message'] ?? $e->getMessage();
        }

        return $this->errorResponse('request_error', $message, $code);
    }

    /**
     * 生成OpenAI格式错误响应
     */
    protected function errorResponse(string $type, string $message, int $httpCode): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'error' => [
                'message' => $message,
                'type' => $type,
                'code' => $httpCode,
            ],
        ], $httpCode);
    }

    /**
     * 读取配置值
     */
    protected function getConfig(string $name, mixed $default = null): mixed
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_aiproxy_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * 获取分组配额倍率
     */
    protected function getGroupMultiplier(string $groupName): float
    {
        try {
            $group = Group::where('name', $groupName)->where('status', 1)->first();
            return $group ? $group->quota_multiplier : 1.0;
        } catch (\Throwable $e) {
            return 1.0;
        }
    }
}
