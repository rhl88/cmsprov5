<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 工作流执行轨迹步骤
 *
 * append-only 记录一次流程运行实际走过的节点与连线，用于「运行调试」在画布上可视化流向。
 * 一条 FlowLog（一次运行）对应多条 FlowTraceStep（按 step_no 递增排序）。
 */
class FlowTraceStep extends Model
{
    protected $table = 'app_cmspro_flow_trace_steps';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    // 轨迹类型
    public const KIND_NODE = 'node';
    public const KIND_LINE = 'line';

    // 执行状态
    public const STATUS_FAILED = 0;
    public const STATUS_SUCCESS = 1;
    public const STATUS_SKIPPED = 2;

    protected $fillable = [
        'log_id',
        'flow_id',
        'step_no',
        'kind',
        'node_no',
        'app_alias',
        'from_node_no',
        'to_node_no',
        'status',
        'message',
        'result_data',
        'duration',
    ];

    protected $casts = [
        'log_id' => 'integer',
        'flow_id' => 'integer',
        'step_no' => 'integer',
        'status' => 'integer',
        'duration' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联执行日志
     */
    public function log(): BelongsTo
    {
        return $this->belongsTo(FlowLog::class, 'log_id');
    }
}
