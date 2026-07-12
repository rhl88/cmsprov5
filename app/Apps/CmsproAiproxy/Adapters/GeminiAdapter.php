<?php

namespace App\Apps\CmsproAiproxy\Adapters;

use App\Apps\CmsproAiproxy\OutboundProtocols\GeminiOutboundProtocol;
use App\Apps\CmsproAiproxy\Support\Canonical\CanonicalRequestBuilder;
use App\Apps\CmsproAiproxy\Support\Canonical\CanonicalStreamEvent;

class GeminiAdapter extends BaseAdapter
{
    /**
     * 非流式Chat补全（Gemini格式转换）
     */
    public function chatCompletions(array $params): array
    {
        $client = $this->createClient();
        $model = $params['model'] ?? 'gemini-pro';
        $url = rtrim($this->channel->api_base, '/') . '/' . $model . ':generateContent?key=' . $this->channel->api_key;

        $geminiParams = $this->convertToGeminiFormat($params);

        $response = $client->post($url, [
            'json' => $geminiParams,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
        ]);

        $result = json_decode($response->getBody()->getContents(), true);

        return $this->convertToOpenAIFormat($result, $model);
    }

    /**
     * 流式Chat补全 —— 输出统一流事件（由调用方决定最终格式）
     */
    public function chatCompletionsStream(array $params): \Generator
    {
        $client = $this->createClient(['stream' => true]);
        $model = $params['model'] ?? 'gemini-pro';
        $url = rtrim($this->channel->api_base, '/') . '/' . $model . ':streamGenerateContent?alt=sse&key=' . $this->channel->api_key;

        $geminiParams = $this->convertToGeminiFormat($params);

        $response = $client->post($url, [
            'json' => $geminiParams,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
        ]);

        $body = $response->getBody();
        $buffer = '';
        $messageId = 'chatcmpl-' . bin2hex(random_bytes(12));

        yield CanonicalStreamEvent::messageStart($messageId, $model);

        while (!$body->eof()) {
            $chunk = $body->read(1024);
            $buffer .= $chunk;

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                $line = trim($line);

                if (empty($line) || !str_starts_with($line, 'data: ')) {
                    continue;
                }

                $data = substr($line, 6);
                $geminiChunk = json_decode($data, true);
                if (!$geminiChunk) {
                    continue;
                }

                $candidate = $geminiChunk['candidates'][0] ?? [];
                // 收集所有 text parts 中的文本
                $text = '';
                foreach ($candidate['content']['parts'] ?? [] as $part) {
                    if (isset($part['text'])) {
                        $text .= $part['text'];
                    }
                }

                if ($text !== '') {
                    yield CanonicalStreamEvent::deltaText($text);
                }
            }
        }

        yield CanonicalStreamEvent::messageEnd('stop');
    }

    /**
     * 测试连通性
     */
    public function testConnection(): array
    {
        try {
            $client = new \GuzzleHttp\Client([
                'timeout' => 10,
                'connect_timeout' => 5,
            ]);
            $url = rtrim($this->channel->api_base, '/') . '/models?key=' . $this->channel->api_key;

            $response = $client->get($url);
            $data = json_decode($response->getBody()->getContents(), true);
            $items = $data['models'] ?? [];
            $models = [];
            foreach ($items as $item) {
                $name = $item['name'] ?? '';
                if ($name === '') {
                    continue;
                }
                $models[] = [
                    'name' => $name,
                    'type' => '',
                ];
            }

            return [
                'success' => true,
                'message' => '连接成功',
                'models_count' => count($models),
                'models' => $models,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * 将参数转为 Gemini 格式
     * 支持两种输入：OpenAI 原始格式（测试用）和已解析的标准请求（生产用）
     */
    protected function convertToGeminiFormat(array $params): array
    {
        // 如果已是标准格式（message 含 content_parts），直接使用
        $isCanonical = false;
        foreach ($params['messages'] ?? [] as $msg) {
            if (isset($msg['content_parts'])) {
                $isCanonical = true;
                break;
            }
        }

        if (!$isCanonical) {
            $params = (new CanonicalRequestBuilder())->fromOpenAI($params);
        }

        $params['max_tokens'] = $params['max_tokens'] ?? null;

        return (new GeminiOutboundProtocol($this->channel))->buildPayload($params);
    }

    /**
     * Gemini响应转OpenAI格式
     * 支持 text 和 inlineData 多模态响应
     */
    protected function convertToOpenAIFormat(array $geminiResult, string $model): array
    {
        $candidate = $geminiResult['candidates'][0] ?? [];
        $parts = $candidate['content']['parts'] ?? [];
        $usage = $geminiResult['usageMetadata'] ?? [];

        // 构建 OpenAI content
        $content = '';
        $contentBlocks = [];

        foreach ($parts as $part) {
            if (isset($part['text'])) {
                $contentBlocks[] = ['type' => 'text', 'text' => $part['text']];
                $content .= $part['text'];
            } elseif (isset($part['inlineData'])) {
                $mimeType = $part['inlineData']['mimeType'] ?? 'image/png';
                $data = $part['inlineData']['data'] ?? '';
                $contentBlocks[] = [
                    'type' => 'image_url',
                    'image_url' => [
                        'url' => 'data:' . $mimeType . ';base64,' . $data,
                        'detail' => 'auto',
                    ],
                ];
            }
        }

        // 纯文本响应：content 为字符串；多模态响应：content 为数组
        if (count($contentBlocks) === 1 && ($contentBlocks[0]['type'] ?? '') === 'text') {
            $content = $contentBlocks[0]['text'] ?? '';
        } elseif (count($contentBlocks) > 1) {
            $content = $contentBlocks;
        }

        return [
            'id' => 'chatcmpl-' . bin2hex(random_bytes(12)),
            'object' => 'chat.completion',
            'created' => time(),
            'model' => $model,
            'choices' => [[
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => $content,
                ],
                'finish_reason' => 'stop',
            ]],
            'usage' => [
                'prompt_tokens' => $usage['promptTokenCount'] ?? 0,
                'completion_tokens' => $usage['candidatesTokenCount'] ?? 0,
                'total_tokens' => $usage['totalTokenCount'] ?? 0,
            ],
        ];
    }

}
