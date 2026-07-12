<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\AgentMemory;
use App\Apps\CmsproFlow\Models\AgentRun;

/**
 * 会话记忆服务（Agent Runtime · P0-3）
 *
 * 提供「会话短期记忆」：以 session_id 为纽带，把同一会话下多次 Agent 运行的
 * 对话轮次（user goal / assistant final）持久化，运行时按会话加载历史消息，
 * 拼进本次 messages，让 Agent 记住上下文。纯 MySQL，无向量检索。
 */
class MemoryService
{
    /**
     * 加载会话历史消息（供拼进 messages）
     *
     * 按 (session_id, user_id) 取最近 $limit 条，按 id 升序返回 OpenAI messages 结构。
     * 传入 $agentDefId>0 时额外按 agent_def_id 限定记忆域（不同 Agent 互不串记忆）。
     *
     * @return array<int, array{role:string, content:string}>
     */
    public function loadMessages(string $sessionId, int $userId, int $limit = 0, int $agentDefId = 0): array
    {
        $sessionId = trim($sessionId);
        if ($sessionId === '') {
            return [];
        }

        $limit = $limit > 0 ? $limit : (int) config('cmspro.flow.agent_memory_limit', 20);
        $limit = max(1, min($limit, 100));
        $contentMax = (int) config('cmspro.flow.agent_memory_content_max', 4000);

        // 取最近 $limit 条（按 id 倒序），再翻转成时间正序
        $query = AgentMemory::where('session_id', $sessionId)
            ->where('user_id', $userId);
        if ($agentDefId > 0) {
            $query->where('agent_def_id', $agentDefId);
        }
        $records = $query
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['role', 'content'])
            ->reverse()
            ->values();

        $messages = [];
        foreach ($records as $record) {
            $content = (string) $record->content;
            if ($contentMax > 0 && mb_strlen($content) > $contentMax) {
                $content = mb_substr($content, 0, $contentMax);
            }
            $messages[] = [
                'role' => $record->role,
                'content' => $content,
            ];
        }

        return $messages;
    }

    /**
     * 追加一条会话记忆
     */
    public function append(string $sessionId, int $userId, int $flowId, int $runId, string $role, string $content, int $agentDefId = 0): void
    {
        $sessionId = trim($sessionId);
        $content = trim($content);
        if ($sessionId === '' || $content === '') {
            return;
        }
        if (!in_array($role, [AgentMemory::ROLE_USER, AgentMemory::ROLE_ASSISTANT], true)) {
            return;
        }

        AgentMemory::create([
            'session_id' => $sessionId,
            'user_id' => $userId,
            'flow_id' => $flowId,
            'agent_def_id' => $agentDefId,
            'run_id' => $runId,
            'role' => $role,
            'content' => $content,
        ]);
    }

    /**
     * 运行结束后写入本轮记忆：user(goal) + assistant(final_output)
     */
    public function recordRun(AgentRun $run): void
    {
        $sessionId = (string) ($run->session_id ?? '');
        if (trim($sessionId) === '') {
            return;
        }

        $agentDefId = (int) ($run->agent_def_id ?? 0);

        $this->append($sessionId, (int) $run->user_id, (int) $run->flow_id, (int) $run->id, AgentMemory::ROLE_USER, (string) $run->goal, $agentDefId);

        $final = (string) ($run->final_output ?? '');
        if (trim($final) !== '') {
            $this->append($sessionId, (int) $run->user_id, (int) $run->flow_id, (int) $run->id, AgentMemory::ROLE_ASSISTANT, $final, $agentDefId);
        }
    }

    /**
     * 读取会话历史（供前端展示，按 id 升序）
     *
     * @return array<int, array{id:int, role:string, content:string, run_id:int, create_time:?string}>
     */
    public function history(string $sessionId, int $userId, int $limit = 100): array
    {
        $sessionId = trim($sessionId);
        if ($sessionId === '') {
            return [];
        }
        $limit = max(1, min($limit, 200));

        return AgentMemory::where('session_id', $sessionId)
            ->where('user_id', $userId)
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'role', 'content', 'run_id', 'create_time'])
            ->map(function ($item) {
                return [
                    'id' => (int) $item->id,
                    'role' => $item->role,
                    'content' => (string) $item->content,
                    'run_id' => (int) $item->run_id,
                    'create_time' => $item->create_time,
                ];
            })
            ->all();
    }

    /**
     * 清空某会话记忆，返回删除条数
     */
    public function clearSession(string $sessionId, int $userId): int
    {
        $sessionId = trim($sessionId);
        if ($sessionId === '') {
            return 0;
        }

        return AgentMemory::where('session_id', $sessionId)
            ->where('user_id', $userId)
            ->delete();
    }

    /**
     * 生成新会话标识
     */
    public static function newSessionId(): string
    {
        return 'sess_' . bin2hex(random_bytes(16));
    }
}
