<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;

class PayReconciliationDiff extends BaseModel
{
    protected $table = 'app_payment_reconciliation_diffs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'reconciliation_id',
        'detail_id',
        'type',
        'order_no',
        'channel_order_no',
        'local_amount',
        'channel_amount',
        'handle_result',
        'handler_id',
        'handled_at',
        'status',
    ];

    protected $casts = [
        'local_amount' => 'float',
        'channel_amount' => 'float',
        'handler_id' => 'integer',
        'handled_at' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];
}
