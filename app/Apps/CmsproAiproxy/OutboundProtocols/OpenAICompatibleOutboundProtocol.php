<?php

namespace App\Apps\CmsproAiproxy\OutboundProtocols;

use App\Apps\CmsproAiproxy\Models\Channel;

class OpenAICompatibleOutboundProtocol
{
    public function __construct(protected Channel $channel)
    {
    }

    /**
     * 将标准请求转为 OpenAI Compatible 格式
     * 纯文本消息用 string content，含图片消息用 array content
     */
    public function buildPayload(array $canonicalRequest): array
    {
        $messages = [];

        foreach ($canonicalRequest['messages'] ?? [] as $msg) {
            $contentParts = $msg['content_parts'] ?? [];
            $message = [
                'role' => $msg['role'] ?? 'user',
                'content' => $this->buildOpenAIContent($contentParts),
            ];
            $messages[] = $message;
        }

        $payload = [
            'model' => $canonicalRequest['actual_model'] ?? $canonicalRequest['model'] ?? '',
            'messages' => $messages,
        ];

        if (!empty($canonicalRequest['system'])) {
            array_unshift($payload['messages'], [
                'role' => 'system',
                'content' => $canonicalRequest['system'],
            ]);
        }

        if (isset($canonicalRequest['temperature'])) {
            $payload['temperature'] = (float) $canonicalRequest['temperature'];
        }

        if (isset($canonicalRequest['top_p'])) {
            $payload['top_p'] = (float) $canonicalRequest['top_p'];
        }

        if (isset($canonicalRequest['max_tokens'])) {
            $payload['max_tokens'] = (int) $canonicalRequest['max_tokens'];
        }

        if (isset($canonicalRequest['stream'])) {
            $payload['stream'] = (bool) $canonicalRequest['stream'];
        }

        if (!empty($canonicalRequest['stop'])) {
            $payload['stop'] = $canonicalRequest['stop'];
        }

        return $payload;
    }

    /**
     * 将 content_parts 转为 OpenAI content 格式
     * 纯文本 → string，含多模态 → array of content blocks
     */
    private function buildOpenAIContent(array $contentParts): string|array
    {
        $blocks = [];
        $texts = [];

        foreach ($contentParts as $part) {
            $type = $part['type'] ?? 'text';
            switch ($type) {
                case 'text':
                    $texts[] = $part['text'] ?? '';
                    break;
                case 'image_url':
                    $blocks[] = [
                        'type' => 'text',
                        'text' => implode('', $texts),
                    ];
                    $texts = [];
                    $blocks[] = [
                        'type' => 'image_url',
                        'image_url' => $part['image_url'] ?? [],
                    ];
                    break;
                case 'image_base64':
                    $blocks[] = [
                        'type' => 'text',
                        'text' => implode('', $texts),
                    ];
                    $texts = [];
                    $mime = $part['image_base64']['mime_type'] ?? 'image/jpeg';
                    $data = $part['image_base64']['data'] ?? '';
                    $blocks[] = [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => 'data:' . $mime . ';base64,' . $data,
                            'detail' => $part['image_base64']['detail'] ?? 'auto',
                        ],
                    ];
                    break;
                default:
                    break;
            }
        }

        // 拼接剩余文本
        $remainingText = implode('', $texts);

        if (empty($blocks)) {
            // 纯文本：返回字符串
            return $remainingText;
        }

        // 多模态：返回数组
        if ($remainingText !== '') {
            $blocks[] = ['type' => 'text', 'text' => $remainingText];
        }
        return $blocks;
    }
}
