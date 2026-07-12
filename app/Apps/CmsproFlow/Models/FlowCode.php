<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlowCode extends Model
{
    protected $table = 'app_cmspro_flow_codes';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 代码类型
    public const TYPE_NODE = 'node';
    public const TYPE_LINE = 'line';

    protected $fillable = [
        'flow_id',
        'node_id',
        'type',
        'input_id',
        'output_id',
        'content',
    ];

    protected $casts = [
        'flow_id' => 'integer',
        'node_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联流程
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(Flow::class, 'flow_id');
    }

    /**
     * 关联节点
     */
    public function node(): BelongsTo
    {
        return $this->belongsTo(FlowNode::class, 'node_id');
    }
}
