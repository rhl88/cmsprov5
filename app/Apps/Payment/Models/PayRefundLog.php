<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class PayRefundLog extends BaseModel
{
    protected $table = 'app_payment_refund_logs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'refund_id',
        'from_status',
        'to_status',
        'action',
        'remark',
    ];

    protected $casts = [
        'from_status' => 'integer',
        'to_status' => 'integer',
    ];
}
