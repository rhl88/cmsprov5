<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Agent 触发器（Agent Runtime · P1-7 真实调度）
 *
 * 统一承载三种触发方式（cron/webhook/event）与 Agent 运行参数的绑定。
 */
class AgentTrigger extends Model
{
    protected $table = 'app_cmspro_flow_agent_triggers';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 触发类型
    public const TYPE_CRON = 1;
    public const TYPE_WEBHOOK = 2;
    public const TYPE_EVENT = 3;

    // 状态
    public const STATUS_DISABLED = 0;
    public const STATUS_ENABLED = 1;

    protected $fillable = [
        'user_id',
        'flow_id',
        'agent_def_id',
        'name',
        'type',
        'status',
        'cron_expression',
        'task_id',
        'webhook_token',
        'event_name',
        'goal',
        'system_prompt',
        'model',
        'tools',
        'max_steps',
        'last_triggered_at',
        'trigger_count',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'flow_id' => 'integer',
        'agent_def_id' => 'integer',
        'type' => 'integer',
        'status' => 'integer',
        'task_id' => 'integer',
        'tools' => 'array',
        'max_steps' => 'integer',
        'trigger_count' => 'integer',
        'last_triggered_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 触发类型映射
     */
    public static function typeMap(): array
    {
        return [
            self::TYPE_CRON => '定时(cron)',
            self::TYPE_WEBHOOK => '回调(webhook)',
            self::TYPE_EVENT => '事件(event)',
        ];
    }

    /**
     * 获取类型名称
     */
    public function getTypeNameAttribute(): string
    {
        return self::typeMap()[$this->type] ?? '未知';
    }

    /**
     * 关联工作流
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(Flow::class, 'flow_id');
    }
}
