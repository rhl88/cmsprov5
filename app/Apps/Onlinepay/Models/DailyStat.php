<?php

namespace App\Apps\Onlinepay\Models;

use App\Models\BaseModel;

class DailyStat extends BaseModel
{
    protected $table = 'app_onlinepay_daily_stats';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'stat_date',
        'channel',
        'total_orders',
        'paid_orders',
        'total_amount',
        'paid_amount',
        'refund_amount',
    ];

    protected $casts = [
        'stat_date' => 'date:Y-m-d',
        'total_orders' => 'integer',
        'paid_orders' => 'integer',
        'total_amount' => 'float',
        'paid_amount' => 'float',
        'refund_amount' => 'float',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
