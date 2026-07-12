<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Agent 审批记录（Agent Runtime · P2-11 人在环路）
 *
 * 当 Agent 准备调用「需审批工具」时暂停并写入一条待审批记录，
 * 人工 approve/reject 后据此恢复或终止运行。
 */
class AgentApproval extends Model
{
    protected $table = 'app_cmspro_flow_agent_approvals';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 审批状态
    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_REJECTED = 2;

    protected $fillable = [
        'run_id',
        'user_id',
        'step_no',
        'tool_calls',
        'summary',
        'status',
        'decided_by',
        'comment',
        'decided_at',
    ];

    protected $casts = [
        'run_id' => 'integer',
        'user_id' => 'integer',
        'step_no' => 'integer',
        'tool_calls' => 'array',
        'status' => 'integer',
        'decided_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public static function statusMap(): array
    {
        return [
            self::STATUS_PENDING => '待审批',
            self::STATUS_APPROVED => '已通过',
            self::STATUS_REJECTED => '已拒绝',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function getStatusNameAttribute(): string
    {
        return self::statusMap()[$this->status] ?? '未知';
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(AgentRun::class, 'run_id');
    }
}
