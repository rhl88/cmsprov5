<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Agent 会话记忆（Agent Runtime · P0-3）
 *
 * append-only：一条记录对应一轮对话中的一条消息（user 或 assistant）。
 * 同一 session_id 的记忆按 id 升序拼成历史，跨 run 注入 messages 实现会话短期记忆。
 */
class AgentMemory extends Model
{
    protected $table = 'app_cmspro_flow_agent_memories';

    public const CREATED_AT = 'create_time';

    // append-only：无更新时间
    public const UPDATED_AT = null;

    // 消息角色
    public const ROLE_USER = 'user';
    public const ROLE_ASSISTANT = 'assistant';

    protected $fillable = [
        'session_id',
        'user_id',
        'flow_id',
        'agent_def_id',
        'run_id',
        'role',
        'content',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'flow_id' => 'integer',
        'agent_def_id' => 'integer',
        'run_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联运行记录
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(AgentRun::class, 'run_id');
    }
}
