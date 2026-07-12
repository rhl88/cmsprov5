<?php

namespace App\Apps\CmsproDeepseek2api\Services;

use App\Apps\CmsproDeepseek2api\Models\Session;

/**
 * 会话映射管理器
 *
 * 负责在 OpenAI messages 历史与 DeepSeek 网页端会话状态之间建立映射，
 * 让追加提问能够复用原有 chat_session_id 与 parent_message_id。
 *
 * 匹配策略：以"第一条 user 消息内容 + 模型 + 客户端 IP"作为会话种子。
 * OpenAI 协议没有会话标识，客户端每次都发完整 messages，但同一会话的
 * 第一条 user 消息通常保持不变，因此用它作为复用依据最稳定。
 * 不再依赖 assistant 内容逐字符一致，避免客户端格式化导致的失配。
 */
class SessionManager
{
    protected int $ttlMinutes;

    public function __construct(int $ttlMinutes = 120)
    {
        $this->ttlMinutes = max(1, $ttlMinutes);
    }

    public function findExistingSession(array $messages, string $model, string $clientIp): ?Session
    {
        // 第一轮（无 user 消息或只有一条）无历史可复用
        $firstUserMessage = $this->extractFirstUserMessage($messages);
        if ($firstUserMessage === null) {
            return null;
        }

        // 仅当客户端带来多轮历史时才尝试复用，避免单轮请求误命中
        $userMessageCount = 0;
        foreach ($messages as $message) {
            if (($message['role'] ?? '') === 'user') {
                $userMessageCount++;
            }
        }
        if ($userMessageCount < 2) {
            return null;
        }

        $sessionKey = $this->buildSessionKey($firstUserMessage, $model, $clientIp);

        return Session::query()
            ->where('session_key', $sessionKey)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()->format('Y-m-d H:i:s'));
            })
            ->first();
    }

    public function storeResponseContext(
        array $messages,
        string $assistantContent,
        string $model,
        string $clientIp,
        string $chatSessionId,
        int|string|null $responseMessageId,
        ?string $title = null
    ): void {
        $firstUserMessage = $this->extractFirstUserMessage($messages);
        if ($firstUserMessage === null) {
            // 没有任何 user 消息时退化为基于完整 messages 的哈希，保证写不报错
            $sessionKey = hash('sha256', json_encode([
                'model' => $model,
                'client_ip' => $clientIp,
                'fallback' => $this->normalizeMessages($messages),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } else {
            $sessionKey = $this->buildSessionKey($firstUserMessage, $model, $clientIp);
        }

        // DeepSeek 上游可能通过 SSE title 事件下发会话标题；
        // 若未捕获到，则用第一条 user 消息前 50 字符兜底，便于后台检索
        $resolvedTitle = $this->resolveTitle($title, $messages);

        // 完整消息数 = 客户端发来的 messages 数 + 本次 assistant 回复
        $messageCount = count($messages) + ($assistantContent !== '' ? 1 : 0);

        Session::query()->updateOrCreate(
            ['session_key' => $sessionKey],
            [
                'chat_session_id' => $chatSessionId,
                'title' => $resolvedTitle,
                'parent_message_id' => $responseMessageId === null ? null : (string) $responseMessageId,
                'model' => $model,
                'client_ip' => $clientIp,
                'message_count' => $messageCount,
                'expires_at' => now()->addMinutes($this->ttlMinutes)->format('Y-m-d H:i:s'),
            ]
        );
    }

    /**
     * 解析最终落库的会话标题
     *
     * 优先使用上游下发的 title；若为空，则回退到第一条 user 消息的前 50 字符。
     */
    protected function resolveTitle(?string $title, array $messages): ?string
    {
        if ($title !== null && $title !== '') {
            return mb_substr($title, 0, 255);
        }

        $firstUser = $this->extractFirstUserMessage($messages);
        if ($firstUser === null) {
            return null;
        }

        $content = $this->normalizeContent($firstUser['content'] ?? '');
        $content = trim($content);
        if ($content === '') {
            return null;
        }

        return mb_substr($content, 0, 50);
    }

    /**
     * 从 messages 中提取第一条 role=user 的消息
     */
    protected function extractFirstUserMessage(array $messages): ?array
    {
        foreach ($messages as $message) {
            if (($message['role'] ?? '') !== 'user') {
                continue;
            }
            return $message;
        }
        return null;
    }

    /**
     * 会话种子哈希：第一条 user 消息 + 模型 + 客户端 IP
     *
     * 同一种子视为同一会话，多轮请求复用同一记录。
     */
    protected function buildSessionKey(array $firstUserMessage, string $model, string $clientIp): string
    {
        $payload = [
            'model' => $model,
            'client_ip' => $clientIp,
            'first_user' => [
                'role' => 'user',
                'content' => $this->normalizeContent($firstUserMessage['content'] ?? ''),
            ],
        ];

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected function normalizeMessages(array $messages): array
    {
        return array_map(function (array $message): array {
            return [
                'role' => $message['role'] ?? 'user',
                'content' => $this->normalizeContent($message['content'] ?? ''),
            ];
        }, array_values($messages));
    }

    protected function normalizeContent(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        return json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
