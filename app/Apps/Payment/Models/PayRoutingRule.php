<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayRoutingRule extends BaseModel
{
    protected $table = 'app_payment_routing_rules';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'channel_id',
        'name',
        'priority',
        'weight',
        'pay_method',
        'amount_min',
        'amount_max',
        'time_start',
        'time_end',
        'status',
    ];

    protected $casts = [
        'priority' => 'integer',
        'weight' => 'integer',
        'amount_min' => 'float',
        'amount_max' => 'float',
        'time_start' => 'datetime:Y-m-d H:i:s',
        'time_end' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(PayChannel::class, 'channel_id');
    }
}
