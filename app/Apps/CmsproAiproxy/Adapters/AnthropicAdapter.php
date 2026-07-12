<?php

namespace App\Apps\CmsproAiproxy\Adapters;

use App\Apps\CmsproAiproxy\Models\Channel;
use App\Apps\CmsproAiproxy\OutboundProtocols\AnthropicOutboundProtocol;
use App\Apps\CmsproAiproxy\Support\Canonical\CanonicalStreamEvent;

class AnthropicAdapter extends BaseAdapter
{
    /**
     * 非流式 Chat 补全 —— Anthropic /v1/messages
     */
    public function chatCompletions(array $params): array
    {
        $client = $this->createAnthropicClient();
        $url = rtrim($this->channel->api_base, '/') . '/v1/messages';

        $protocol = new AnthropicOutboundProtocol($this->channel);
        $payload = $protocol->buildPayload($params);
        $payload['stream'] = false;

        $response = $client->post($url, [
            'json' => $payload,
        ]);

        $result = json_decode($response->getBody()->getContents(), true);

        return $this->convertToOpenAIFormat($result, $payload['model'] ?? '');
    }

    /**
     * 流式 Chat 补全 —— 输出统一流事件
     */
    public function chatCompletionsStream(array $params): \Generator
    {
        $client = $this->createAnthropicClient(['stream' => true]);
        $url = rtrim($this->channel->api_base, '/') . '/v1/messages';

        $protocol = new AnthropicOutboundProtocol($this->channel);
        $payload = $protocol->buildPayload($params);
        $payload['stream'] = true;

        $response = $client->post($url, [
            'json' => $payload,
        ]);

        $body = $response->getBody();
        $buffer = '';
        $messageId = 'chatcmpl-' . bin2hex(random_bytes(12));
        $model = $payload['model'] ?? '';
        $started = false;
        $contentBlocks = [];

        while (!$body->eof()) {
            $chunk = $body->read(1024);
            $buffer .= $chunk;

            while (($pos = strpos($buffer, "\n\n")) !== false) {
                $pair = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 2);

                $lines = explode("\n", trim($pair));
                $eventType = '';
                $eventData = '';

                foreach ($lines as $line) {
                    if (str_starts_with($line, 'event: ')) {
                        $eventType = trim(substr($line, 7));
                    }
                    if (str_starts_with($line, 'data: ')) {
                        $eventData = trim(substr($line, 6));
                    }
                }

                if ($eventData === '') {
                    continue;
                }

                $data = json_decode($eventData, true);
                if (!$data) {
                    continue;
                }

                if (!$started) {
                    $started = true;
                    yield CanonicalStreamEvent::messageStart($messageId, $model);
                }

                switch ($eventType) {
                    case 'content_block_start':
                        $block = $data['content_block'] ?? [];
                        $blockIndex = $data['index'] ?? 0;
                        $contentBlocks[$blockIndex] = $block;
                        break;

                    case 'content_block_delta':
                        $delta = $data['delta'] ?? [];
                        $deltaType = $delta['type'] ?? '';

                        if ($deltaType === 'text_delta') {
                            yield CanonicalStreamEvent::deltaText((string) ($delta['text'] ?? ''));
                        }
                        break;

                    case 'message_delta':
                        $deltaUsage = $data['usage'] ?? [];
                        if (isset($deltaUsage['input_tokens'])) {
                            yield CanonicalStreamEvent::usage(
                                (int) ($deltaUsage['input_tokens'] ?? 0),
                                (int) ($deltaUsage['output_tokens'] ?? 0),
                                (int) (($deltaUsage['input_tokens'] ?? 0) + ($deltaUsage['output_tokens'] ?? 0)),
                            );
                        }
                        break;

                    case 'message_stop':
                        yield CanonicalStreamEvent::messageEnd('stop');
                        return;

                    case 'error':
                        yield CanonicalStreamEvent::error(
                            $data['error']['message'] ?? '未知错误',
                            (int) ($data['error']['code'] ?? 500),
                        );
                        return;
                }
            }
        }
    }

    /**
     * 测试连通性 —— 拉取模型列表
     */
    public function testConnection(): array
    {
        try {
            $client = $this->createAnthropicClient();
            $url = rtrim($this->channel->api_base, '/') . '/v1/models';

            $response = $client->get($url, [
                'timeout' => 10,
                'connect_timeout' => 5,
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            $items = $data['data'] ?? [];
            $models = [];
            foreach ($items as $item) {
                $name = $item['id'] ?? '';
                if ($name === '') {
                    continue;
                }
                $models[] = [
                    'name' => $name,
                    'type' => $item['type'] ?? '',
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
     * 创建 Anthropic HTTP 客户端（x-api-key 鉴权）
     */
    protected function createAnthropicClient(array $options = []): \GuzzleHttp\Client
    {
        $defaults = [
            'timeout' => $this->getTimeout(),
            'connect_timeout' => 10,
            'headers' => [
                'x-api-key' => $this->channel->api_key,
                'Content-Type' => 'application/json',
                'anthropic-version' => '2023-06-01',
            ],
            'verify' => $this->shouldVerifySsl(),
        ];

        return new \GuzzleHttp\Client(array_merge($defaults, $options));
    }

    /**
     * Anthropic 响应转 OpenAI 格式
     * 支持 text 和 image 多模态响应
     */
    protected function convertToOpenAIFormat(array $anthropicResult, string $model): array
    {
        $contentBlocks = [];

        foreach ($anthropicResult['content'] ?? [] as $block) {
            $type = $block['type'] ?? '';
            if ($type === 'text') {
                $contentBlocks[] = [
                    'type' => 'text',
                    'text' => $block['text'] ?? '',
                ];
            } elseif ($type === 'image') {
                $source = $block['source'] ?? [];
                if (($source['type'] ?? '') === 'base64') {
                    $contentBlocks[] = [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => 'data:' . ($source['media_type'] ?? 'image/png') . ';base64,' . ($source['data'] ?? ''),
                            'detail' => 'auto',
                        ],
                    ];
                } elseif (($source['type'] ?? '') === 'url') {
                    $contentBlocks[] = [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => $source['url'] ?? '',
                            'detail' => 'auto',
                        ],
                    ];
                }
            }
        }

        // 纯文本响应：content 为字符串；多模态响应：content 为数组
        $hasOnlyText = true;
        foreach ($contentBlocks as $block) {
            if (($block['type'] ?? '') !== 'text') {
                $hasOnlyText = false;
                break;
            }
        }

        if ($hasOnlyText) {
            $content = '';
            foreach ($contentBlocks as $block) {
                $content .= $block['text'] ?? '';
            }
        } else {
            $content = $contentBlocks;
        }

        $usage = $anthropicResult['usage'] ?? [];

        return [
            'id' => $anthropicResult['id'] ?? ('chatcmpl-' . bin2hex(random_bytes(12))),
            'object' => 'chat.completion',
            'created' => time(),
            'model' => $model,
            'choices' => [[
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => $content,
                ],
                'finish_reason' => ($anthropicResult['stop_reason'] ?? '') === 'end_turn' ? 'stop' : ($anthropicResult['stop_reason'] ?? 'stop'),
            ]],
            'usage' => [
                'prompt_tokens' => $usage['input_tokens'] ?? 0,
                'completion_tokens' => $usage['output_tokens'] ?? 0,
                'total_tokens' => ($usage['input_tokens'] ?? 0) + ($usage['output_tokens'] ?? 0),
            ],
        ];
    }
}
