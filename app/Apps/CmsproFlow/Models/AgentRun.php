<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Agent 运行记录（Agent Runtime · 自主循环）
 *
 * 一条记录对应一次 AgentLoopEngine 的完整运行（ReAct 主循环）。
 * 逐步细节见关联的 AgentRunStep。
 */
class AgentRun extends Model
{
    protected $table = 'app_cmspro_flow_agent_runs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 运行状态
    public const STATUS_FAILED = 0;
    public const STATUS_SUCCESS = 1;
    public const STATUS_RUNNING = 2;
    public const STATUS_MAX_STEPS = 3;
    public const STATUS_INTERRUPTED = 4;
    public const STATUS_PENDING = 5;
    public const STATUS_WAITING_APPROVAL = 6;

    // 终止原因码
    public const STOP_COMPLETED = 'completed';
    public const STOP_MAX_STEPS = 'max_steps';
    public const STOP_TOKEN_BUDGET = 'token_budget';
    public const STOP_LOOP_DETECTED = 'loop_detected';
    public const STOP_TIMEOUT = 'timeout';
    public const STOP_LLM_ERROR = 'llm_error';
    public const STOP_EXCEPTION = 'exception';
    public const STOP_INVALID = 'invalid';
    public const STOP_PENDING_APPROVAL = 'pending_approval';
    public const STOP_REJECTED = 'rejected';

    protected $fillable = [
        'flow_id',
        'agent_def_id',
        'user_id',
        'session_id',
        'goal',
        'system_prompt',
        'model',
        'tools',
        'approval_tools',
        'status',
        'stop_reason',
        'final_output',
        'error',
        'messages_snapshot',
        'steps_count',
        'next_step',
        'resume_count',
        'max_steps',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'start_at',
        'end_at',
        'duration',
    ];

    protected $casts = [
        'flow_id' => 'integer',
        'agent_def_id' => 'integer',
        'user_id' => 'integer',
        'tools' => 'array',
        'approval_tools' => 'array',
        'status' => 'integer',
        'steps_count' => 'integer',
        'next_step' => 'integer',
        'resume_count' => 'integer',
        'max_steps' => 'integer',
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'total_tokens' => 'integer',
        'duration' => 'integer',
        'start_at' => 'datetime:Y-m-d H:i:s',
        'end_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 状态映射
     */
    public static function statusMap(): array
    {
        return [
            self::STATUS_FAILED => '失败',
            self::STATUS_SUCCESS => '成功',
            self::STATUS_RUNNING => '运行中',
            self::STATUS_MAX_STEPS => '达到步数上限',
            self::STATUS_INTERRUPTED => '已中断',
            self::STATUS_PENDING => '排队中',
            self::STATUS_WAITING_APPROVAL => '待审批',
        ];
    }

    /**
     * 是否可续跑（达到上限或被中断）
     */
    public function isResumable(): bool
    {
        return in_array($this->status, [self::STATUS_MAX_STEPS, self::STATUS_INTERRUPTED], true);
    }

    /**
     * 是否处于排队等待执行状态（异步入队初始态）
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * 是否处于待人工审批状态（P2-11 人在环路）
     */
    public function isWaitingApproval(): bool
    {
        return $this->status === self::STATUS_WAITING_APPROVAL;
    }

    /**
     * 终止原因中文映射
     */
    public static function stopReasonMap(): array
    {
        return [
            self::STOP_COMPLETED => '已完成',
            self::STOP_MAX_STEPS => '达到步数上限',
            self::STOP_TOKEN_BUDGET => '达到 Token 预算上限',
            self::STOP_LOOP_DETECTED => '检测到重复循环',
            self::STOP_TIMEOUT => '运行超时',
            self::STOP_LLM_ERROR => 'LLM 调用失败',
            self::STOP_EXCEPTION => '运行异常',
            self::STOP_INVALID => '前置校验失败',
            self::STOP_PENDING_APPROVAL => '等待人工审批',
            self::STOP_REJECTED => '人工拒绝执行',
        ];
    }

    /**
     * 获取终止原因名称
     */
    public function getStopReasonNameAttribute(): string
    {
        if ($this->stop_reason === null || $this->stop_reason === '') {
            return '';
        }
        return self::stopReasonMap()[$this->stop_reason] ?? $this->stop_reason;
    }

    /**
     * 获取状态名称
     */
    public function getStatusNameAttribute(): string
    {
        return self::statusMap()[$this->status] ?? '未知';
    }

    /**
     * 关联工作流
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(Flow::class, 'flow_id');
    }

    /**
     * 关联运行步骤
     */
    public function steps(): HasMany
    {
        return $this->hasMany(AgentRunStep::class, 'run_id')->orderBy('step_no');
    }
}
