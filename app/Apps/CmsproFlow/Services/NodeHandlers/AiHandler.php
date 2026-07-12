<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use Illuminate\Support\Facades\Http;

/**
 * AI 大模型调用节点处理器
 *
 * 封装对 Aiproxy（或任意 OpenAI 兼容 API）的模型调用。
 * 支持流式/非流式、自定义模型、System Prompt、Temperature 设置。
 *
 * 与 ApiHandler 的区别：本处理器专为大模型对话设计，
 * 预置 Aiproxy 认证、自动拼接 messages、处理 stream 输出。
 */
class AiHandler extends AbstractNodeHandler
{
    protected string $alias = 'ai_model';
    protected string $name = 'AI模型调用';

    /**
     * Aiproxy 基础地址与密钥，允许从 formData 或配置中读取
     */
    protected string $defaultBaseUrl;
    protected string $defaultApiKey;

    public function __construct()
    {
        $this->defaultBaseUrl = config('cmspro.flow.aiproxy_base_url', env('AIPROXY_BASE_URL', 'http://localhost/v1'));
        $this->defaultApiKey = config('cmspro.flow.aiproxy_api_key', env('AIPROXY_API_KEY', ''));
    }

    public function execute(array $formData, array $context): array
    {
        $model = $this->getField($formData, 'model', 'deepseek-chat');
        $systemPrompt = $this->getField($formData, 'system_prompt', '你是一个有用的AI助手。');
        $temperature = (float) $this->getField($formData, 'temperature', 0.7);
        $maxTokens = (int) $this->getField($formData, 'max_tokens', 4096);
        $stream = (bool) $this->getField($formData, 'stream', false);
        $timeout = (int) $this->getField($formData, 'timeout', 60);
        $baseUrl = $this->getField($formData, 'base_url', $this->defaultBaseUrl);
        $apiKey = $this->getField($formData, 'api_key', $this->defaultApiKey);

        // 工具调用配置
        $enableTools = (bool) $this->getField($formData, 'enable_tools', false);
        $toolWhitelist = $this->getField($formData, 'tools', []);
        if (!is_array($toolWhitelist)) {
            $toolWhitelist = [];
        }
        $maxToolRounds = (int) $this->getField($formData, 'max_tool_rounds', 5);

        // 从上下文中获取上游输入作为用户消息
        $userMessage = $this->buildUserMessage($formData, $context);

        if (empty($userMessage)) {
            return $this->failure('AI调用缺少输入内容，请连接上游节点或填写用户消息');
        }

        // 启用工具时走 ReAct 回填循环；否则保持原单轮调用（向后兼容）
        if ($enableTools && !$stream) {
            return $this->executeWithTools(
                $model,
                $systemPrompt,
                $userMessage,
                $temperature,
                $maxTokens,
                $timeout,
                $baseUrl,
                $apiKey,
                $toolWhitelist,
                $maxToolRounds,
                $context
            );
        }

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post(rtrim($baseUrl, '/') . '/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userMessage],
                    ],
                    'temperature' => $temperature,
                    'max_tokens' => $maxTokens,
                    'stream' => $stream,
                ]);

            if (!$response->successful()) {
                $this->log('error', 'AI模型调用HTTP失败', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'model' => $model,
                ]);
                return $this->failure('AI模型调用失败：HTTP ' . $response->status() . ' - ' . $response->body());
            }

            if ($stream) {
                // 流式响应处理：解析 SSE 格式，只取最终完整文本
                $body = $response->body();
                $fullContent = $this->parseStreamResponse($body);
                $result = [
                    'content' => $fullContent,
                    'model' => $model,
                    'stream' => true,
                ];
            } else {
                $json = $response->json();
                $content = $json['choices'][0]['message']['content'] ?? '';
                $usage = $json['usage'] ?? [];

                $result = [
                    'content' => $content,
                    'model' => $model,
                    'usage' => $usage,
                    'stream' => false,
                ];
            }

            $this->log('info', 'AI模型调用成功', [
                'model' => $model,
                'content_length' => mb_strlen($result['content'] ?? ''),
                'stream' => $stream,
            ]);

            return $this->success('AI模型调用成功', $result);

        } catch (\Throwable $e) {
            $this->log('error', 'AI模型调用异常', [
                'model' => $model,
                'error' => $e->getMessage(),
            ]);
            return $this->failure('AI模型调用异常：' . $e->getMessage());
        }
    }

    /**
     * 带工具调用的执行（单节点 ReAct 回填循环）
     *
     * LLM 请求工具 → 执行工具 → 结果回填 messages → LLM 继续，
     * 最多 $maxRounds 轮，直到 LLM 输出最终答案或达到轮数上限。
     *
     * @return array {success, message, data:{content, model, tool_trace, rounds}}
     */
    protected function executeWithTools(
        string $model,
        string $systemPrompt,
        string $userMessage,
        float $temperature,
        int $maxTokens,
        int $timeout,
        string $baseUrl,
        string $apiKey,
        array $toolWhitelist,
        int $maxRounds,
        array $context
    ): array {
        /** @var \App\Apps\CmsproFlow\Services\ToolRegistry $registry */
        $registry = app(\App\Apps\CmsproFlow\Services\ToolRegistry::class);
        $toolSchemas = $registry->toOpenAiSchemas($toolWhitelist);

        if (empty($toolSchemas)) {
            // 无可用工具则退回普通单轮
            return $this->failure('已启用工具调用，但无可用工具，请检查工具白名单配置');
        }

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userMessage],
        ];

        $maxRounds = max(1, min($maxRounds, 10));
        $toolTrace = [];

        try {
            for ($round = 1; $round <= $maxRounds; $round++) {
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'Authorization' => 'Bearer ' . $apiKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post(rtrim($baseUrl, '/') . '/chat/completions', [
                        'model' => $model,
                        'messages' => $messages,
                        'temperature' => $temperature,
                        'max_tokens' => $maxTokens,
                        'tools' => $toolSchemas,
                        'tool_choice' => 'auto',
                    ]);

                if (!$response->successful()) {
                    $this->log('error', 'AI工具调用HTTP失败', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                        'model' => $model,
                        'round' => $round,
                    ]);
                    return $this->failure('AI模型调用失败：HTTP ' . $response->status() . ' - ' . $response->body());
                }

                $json = $response->json();
                $choice = $json['choices'][0]['message'] ?? [];
                $toolCalls = $choice['tool_calls'] ?? [];

                // 无工具调用 → LLM 给出最终答案
                if (empty($toolCalls)) {
                    $content = $choice['content'] ?? '';
                    $this->log('info', 'AI工具调用完成', [
                        'model' => $model,
                        'rounds' => $round,
                        'tool_calls' => count($toolTrace),
                    ]);
                    return $this->success('AI模型调用成功', [
                        'content' => $content,
                        'model' => $model,
                        'usage' => $json['usage'] ?? [],
                        'stream' => false,
                        'tool_trace' => $toolTrace,
                        'rounds' => $round,
                    ]);
                }

                // 追加 assistant 的 tool_calls 消息
                $messages[] = [
                    'role' => 'assistant',
                    'content' => $choice['content'] ?? null,
                    'tool_calls' => $toolCalls,
                ];

                // 逐个执行工具并回填结果
                foreach ($toolCalls as $call) {
                    $callId = $call['id'] ?? '';
                    $fnName = $call['function']['name'] ?? '';
                    $rawArgs = $call['function']['arguments'] ?? '{}';
                    $arguments = json_decode($rawArgs, true);
                    if (!is_array($arguments)) {
                        $arguments = [];
                    }

                    $toolResult = $registry->execute($fnName, $arguments, $context);
                    $resultText = $this->stringifyToolResult($toolResult);

                    $toolTrace[] = [
                        'round' => $round,
                        'tool' => $fnName,
                        'arguments' => $arguments,
                        'success' => $toolResult['success'] ?? false,
                        'message' => $toolResult['message'] ?? '',
                    ];

                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $callId,
                        'content' => $resultText,
                    ];
                }
            }

            // 达到轮数上限仍未收敛
            $this->log('warning', 'AI工具调用达到轮数上限', [
                'model' => $model,
                'max_rounds' => $maxRounds,
            ]);
            return $this->success('AI工具调用达到最大轮数上限，返回当前进展', [
                'content' => '（已达到最大工具调用轮数，未得到最终答案）',
                'model' => $model,
                'stream' => false,
                'tool_trace' => $toolTrace,
                'rounds' => $maxRounds,
            ]);

        } catch (\Throwable $e) {
            $this->log('error', 'AI工具调用异常', [
                'model' => $model,
                'error' => $e->getMessage(),
            ]);
            return $this->failure('AI工具调用异常：' . $e->getMessage());
        }
    }

    /**
     * 将工具执行结果转为传给 LLM 的文本
     */
    protected function stringifyToolResult(array $toolResult): string
    {
        $payload = [
            'success' => $toolResult['success'] ?? false,
            'message' => $toolResult['message'] ?? '',
            'data' => $toolResult['data'] ?? null,
        ];
        $text = json_encode($payload, JSON_UNESCAPED_UNICODE);
        // 防止单个工具结果过长撑爆上下文
        return mb_substr($text ?: '', 0, 8000);
    }

    /**
     * 构建用户消息
     *
     * 优先取 formData.user_message 字段，若空则取上游节点输出。
     */
    protected function buildUserMessage(array $formData, array $context): string
    {
        $explicit = $this->getField($formData, 'user_message', '');
        if (!empty($explicit)) {
            return $explicit;
        }

        // 从上游输出拼接
        $upstream = $this->getUpstreamOutput($context);
        if (!empty($upstream)) {
            if (is_string($upstream)) {
                return $upstream;
            }
            if (is_array($upstream)) {
                // 取 content 字段，或 JSON 编码整个数组
                return $upstream['content'] ?? $upstream['body'] ?? json_encode($upstream, JSON_UNESCAPED_UNICODE);
            }
        }

        return '';
    }

    /**
     * 解析 SSE 流式响应，提取完整文本
     */
    protected function parseStreamResponse(string $body): string
    {
        $lines = explode("\n", $body);
        $fullContent = '';

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }
            if (!str_starts_with($line, 'data: ')) {
                continue;
            }

            $data = substr($line, 6);
            if ($data === '[DONE]') {
                continue;
            }

            $chunk = json_decode($data, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                continue;
            }

            $delta = $chunk['choices'][0]['delta']['content'] ?? '';
            $fullContent .= $delta;
        }

        return $fullContent;
    }
}
