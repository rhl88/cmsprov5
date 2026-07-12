<?php

namespace App\Apps\CmsproAiproxy\Adapters;

use App\Apps\CmsproAiproxy\OutboundProtocols\OpenAICompatibleOutboundProtocol;
use App\Apps\CmsproAiproxy\Support\Canonical\CanonicalStreamEvent;

class OpenAICompatibleAdapter extends BaseAdapter
{
    /**
     * 将标准请求转为 OpenAI 格式后发送非流式请求
     */
    public function chatCompletions(array $params): array
    {
        $client = $this->createClient();
        $url = rtrim($this->channel->api_base, '/') . '/chat/completions';

        $protocol = new OpenAICompatibleOutboundProtocol($this->channel);
        $payload = $protocol->buildPayload($params);
        $payload['stream'] = false;

        $response = $client->post($url, [
            'json' => $payload,
        ]);

        return json_decode($response->getBody()->getContents(), true);
    }

    /**
     * 流式Chat补全 —— 输出统一流事件
     */
    public function chatCompletionsStream(array $params): \Generator
    {
        $client = $this->createClient(['stream' => true]);
        $url = rtrim($this->channel->api_base, '/') . '/chat/completions';

        $protocol = new OpenAICompatibleOutboundProtocol($this->channel);
        $payload = $protocol->buildPayload($params);
        $payload['stream'] = true;

        $response = $client->post($url, [
            'json' => $payload,
        ]);

        $body = $response->getBody();
        $buffer = '';
        $started = false;
        $messageId = '';
        $model = $payload['model'] ?? '';

        while (!$body->eof()) {
            $chunk = $body->read(1024);
            $buffer .= $chunk;

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                $line = trim($line);

                if (empty($line)) {
                    continue;
                }

                if (str_starts_with($line, 'data: ')) {
                    $data = substr($line, 6);
                    if ($data === '[DONE]') {
                        yield CanonicalStreamEvent::messageEnd('stop');
                        return;
                    }

                    $chunkData = json_decode($data, true);
                    if (!$chunkData) {
                        continue;
                    }

                    if (!$started) {
                        $started = true;
                        $messageId = $chunkData['id'] ?? '';
                        $model = $chunkData['model'] ?? $model;
                        yield CanonicalStreamEvent::messageStart($messageId, $model);
                    }

                    $choice = $chunkData['choices'][0] ?? [];
                    $delta = $choice['delta'] ?? [];

                    if (isset($delta['reasoning_content']) && $delta['reasoning_content'] !== '') {
                        yield CanonicalStreamEvent::deltaThinking($delta['reasoning_content']);
                    } elseif (isset($delta['reasoning']) && $delta['reasoning'] !== '') {
                        yield CanonicalStreamEvent::deltaThinking($delta['reasoning']);
                    }

                    if (isset($delta['content']) && $delta['content'] !== '') {
                        yield CanonicalStreamEvent::deltaText($delta['content']);
                    }

                    if (isset($delta['tool_calls'])) {
                        foreach ($delta['tool_calls'] as $tc) {
                            yield CanonicalStreamEvent::deltaToolCall(
                                $tc['id'] ?? '',
                                $tc['function']['name'] ?? '',
                                $tc['function']['arguments'] ?? ''
                            );
                        }
                    }

                    if (isset($chunkData['usage'])) {
                        yield CanonicalStreamEvent::usage(
                            $chunkData['usage']['prompt_tokens'] ?? 0,
                            $chunkData['usage']['completion_tokens'] ?? 0,
                            $chunkData['usage']['total_tokens'] ?? 0,
                        );
                    }
                }
            }
        }
    }

    /**
     * 测试连通性
     */
    public function testConnection(): array
    {
        try {
            $client = $this->createClient();
            $url = rtrim($this->channel->api_base, '/') . '/models';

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
}
