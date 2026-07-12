<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Agent 运行步骤（Agent Runtime · 逐步追踪）
 *
 * append-only 日志，记录 ReAct 每一步的 thought / action / observation / final。
 */
class AgentRunStep extends Model
{
    protected $table = 'app_cmspro_flow_agent_run_steps';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    // 步骤类型
    public const TYPE_THOUGHT = 'thought';
    public const TYPE_ACTION = 'action';
    public const TYPE_OBSERVATION = 'observation';
    public const TYPE_FINAL = 'final';
    public const TYPE_APPROVAL = 'approval';

    protected $fillable = [
        'run_id',
        'step_no',
        'type',
        'thought',
        'tool_name',
        'tool_arguments',
        'tool_success',
        'observation',
        'latency_ms',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'error',
    ];

    protected $casts = [
        'run_id' => 'integer',
        'step_no' => 'integer',
        'tool_arguments' => 'array',
        'tool_success' => 'integer',
        'latency_ms' => 'integer',
        'prompt_tokens' => 'integer',
        'completion_tokens' => 'integer',
        'total_tokens' => 'integer',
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
