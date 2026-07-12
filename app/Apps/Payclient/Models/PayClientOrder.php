<?php

namespace App\Apps\Payclient\Models;

use App\Models\BaseModel;

class PayClientOrder extends BaseModel
{
    protected $table = 'app_payclient_orders';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    public const STATUS_PENDING = 0;
    public const STATUS_PAID = 1;
    public const STATUS_CLOSED = 2;
    public const STATUS_FULL_REFUND = 3;
    public const STATUS_PARTIAL_REFUND = 4;

    protected $fillable = [
        'out_trade_no',
        'order_no',
        'amount',
        'real_amount',
        'fee_amount',
        'settlement_amount',
        'pay_method',
        'subject',
        'body',
        'status',
        'pay_url',
        'paid_at',
        'user_id',
        'currency_type_id',
    ];

    protected $casts = [
        'amount' => 'float',
        'real_amount' => 'float',
        'fee_amount' => 'float',
        'settlement_amount' => 'float',
        'status' => 'integer',
        'paid_at' => 'datetime:Y-m-d H:i:s',
        'currency_type_id' => 'integer',
    ];
}
