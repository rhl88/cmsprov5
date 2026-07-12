<?php

namespace App\Apps\Payclient\Models;

use App\Models\BaseModel;

class PayClientNotifyLog extends BaseModel
{
    protected $table = 'app_payclient_notify_logs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'type',
        'order_no',
        'out_trade_no',
        'content',
        'status',
        'response',
    ];

    protected $casts = [
        'content' => 'array',
        'status' => 'integer',
    ];
}
