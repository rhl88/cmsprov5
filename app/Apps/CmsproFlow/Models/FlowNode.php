<?php

namespace App\Apps\CmsproFlow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FlowNode extends Model
{
    protected $table = 'app_cmspro_flow_nodes';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 节点编号为"0"表示连线
    public const LINE_NODE_NO = '0';

    protected $fillable = [
        'flow_id',
        'node_no',
        'app_id',
        'app_alias',
        'form_data',
        'input_id',
        'output_id',
        'position_x',
        'position_y',
        'is_code',
    ];

    protected $casts = [
        'flow_id' => 'integer',
        'app_id' => 'integer',
        'form_data' => 'array',
        'position_x' => 'integer',
        'position_y' => 'integer',
        'is_code' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 是否为连线
     */
    public function isLine(): bool
    {
        return $this->node_no === self::LINE_NODE_NO;
    }

    /**
     * 关联流程
     */
    public function flow(): BelongsTo
    {
        return $this->belongsTo(Flow::class, 'flow_id');
    }

    /**
     * 关联节点应用
     */
    public function app(): BelongsTo
    {
        return $this->belongsTo(NodeApp::class, 'app_id');
    }

    /**
     * 关联代码
     */
    public function code(): HasOne
    {
        return $this->hasOne(FlowCode::class, 'node_id');
    }
}
