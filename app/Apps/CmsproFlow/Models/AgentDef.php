<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 可复用 Agent 实体定义（Agent Runtime · P2-9）
 *
 * 把 Agent 的运行配置（persona + 工具白名单 + 模型 + 步数上限）沉淀为可复用实体，
 * 运行页 / 触发器可通过 agent_def_id 引用，实现「一次定义、多处复用」。
 *
 * 与 FlowAgent（app_cmspro_flow_agents，AI 创建工作流记录）语义无关。
 */
class AgentDef extends Model
{
    protected $table = 'app_cmspro_flow_agent_defs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 状态
    public const STATUS_DISABLED = 0;
    public const STATUS_ENABLED = 1;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'persona',
        'model',
        'tools',
        'approval_tools',
        'max_steps',
        'status',
        'run_count',
        'last_run_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'tools' => 'array',
        'approval_tools' => 'array',
        'max_steps' => 'integer',
        'status' => 'integer',
        'run_count' => 'integer',
        'last_run_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 是否启用
     */
    public function isEnabled(): bool
    {
        return $this->status === self::STATUS_ENABLED;
    }
}
