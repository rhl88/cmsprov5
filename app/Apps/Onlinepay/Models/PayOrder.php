<?php

namespace App\Apps\Onlinepay\Models;

use App\Models\BaseModel;

class PayOrder extends BaseModel
{
    protected $table = 'app_onlinepay_orders';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'order_no',
        'out_trade_no',
        'channel',
        'pay_method',
        'subject',
        'body',
        'amount',
        'real_amount',
        'currency',
        'channel_order_no',
        'pay_url',
        'client_ip',
        'notify_url',
        'callback_url',
        'paid_at',
        'expired_at',
        'status',
        'user_id',
        'user_type',
        'type',
    ];

    protected $casts = [
        'amount' => 'float',
        'real_amount' => 'float',
        'status' => 'integer',
        'paid_at' => 'datetime:Y-m-d H:i:s',
        'expired_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected $appends = ['refundable_amount'];

    public function refunds()
    {
        return $this->hasMany(PayRefund::class, 'order_id');
    }

    public function getRefundableAmountAttribute(): string
    {
        if (! in_array($this->status, [1, 4, 5])) {
            return '0.00';
        }

        $totalRefunded = PayRefund::where('order_id', $this->id)
            ->whereIn('status', [0, 1, 2])
            ->sum('refund_amount');

        return bcsub((string) ($this->real_amount ?? $this->amount), (string) $totalRefunded, 2);
    }
}
