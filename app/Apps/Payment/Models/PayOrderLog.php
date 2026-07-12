<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class PayOrderLog extends BaseModel
{
    protected $table = 'app_payment_order_logs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'from_status',
        'to_status',
        'action',
        'operator_id',
        'remark',
    ];

    protected $casts = [
        'from_status' => 'integer',
        'to_status' => 'integer',
        'operator_id' => 'integer',
    ];
}
