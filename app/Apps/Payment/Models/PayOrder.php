<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayOrder extends BaseModel
{
    protected $table = 'app_payment_orders';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'order_no',
        'out_trade_no',
        'project_id',
        'channel_id',
        'project_channel_id',
        'channel_order_no',
        'pay_method',
        'subject',
        'body',
        'amount',
        'real_amount',
        'fee_amount',
        'settlement_amount',
        'currency',
        'client_ip',
        'device_info',
        'notify_url',
        'callback_url',
        'pay_url',
        'paid_at',
        'expired_at',
        'status',
    ];

    protected $casts = [
        'amount' => 'float',
        'real_amount' => 'float',
        'fee_amount' => 'float',
        'settlement_amount' => 'float',
        'currency' => 'string',
        'paid_at' => 'datetime:Y-m-d H:i:s',
        'expired_at' => 'datetime:Y-m-d H:i:s',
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

    public function logs(): HasMany
    {
        return $this->hasMany(PayOrderLog::class, 'order_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(PayRefund::class, 'order_id');
    }
}
