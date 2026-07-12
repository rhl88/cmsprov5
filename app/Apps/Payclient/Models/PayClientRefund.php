<?php

namespace App\Apps\Payclient\Models;

use App\Models\BaseModel;

class PayClientRefund extends BaseModel
{
    protected $table = 'app_payclient_refunds';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    public const STATUS_PROCESSING = 0;
    public const STATUS_SUCCESS = 1;
    public const STATUS_FAILED = 2;

    protected $fillable = [
        'out_refund_no',
        'refund_no',
        'out_trade_no',
        'refund_amount',
        'total_amount',
        'reason',
        'status',
        'refunded_at',
    ];

    protected $casts = [
        'refund_amount' => 'float',
        'total_amount' => 'float',
        'status' => 'integer',
        'refunded_at' => 'datetime:Y-m-d H:i:s',
    ];
}
