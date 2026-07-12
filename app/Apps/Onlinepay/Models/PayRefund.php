<?php

namespace App\Apps\Onlinepay\Models;

use App\Models\BaseModel;

class PayRefund extends BaseModel
{
    protected $table = 'app_onlinepay_refunds';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'refund_no',
        'out_refund_no',
        'order_id',
        'channel',
        'refund_amount',
        'total_amount',
        'reason',
        'channel_refund_no',
        'channel_error_code',
        'channel_error_msg',
        'review_remark',
        'refunded_at',
        'status',
    ];

    protected $casts = [
        'refund_amount' => 'float',
        'total_amount' => 'float',
        'status' => 'integer',
        'refunded_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function order()
    {
        return $this->belongsTo(PayOrder::class, 'order_id');
    }
}
