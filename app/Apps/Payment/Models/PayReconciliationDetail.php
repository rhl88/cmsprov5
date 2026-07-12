<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class PayReconciliationDetail extends BaseModel
{
    protected $table = 'app_payment_reconciliation_details';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'reconciliation_id',
        'order_no',
        'channel_order_no',
        'local_amount',
        'channel_amount',
        'status',
    ];

    protected $casts = [
        'local_amount' => 'float',
        'channel_amount' => 'float',
        'status' => 'integer',
    ];
}
