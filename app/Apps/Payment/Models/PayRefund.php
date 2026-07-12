<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayRefund extends BaseModel
{
    protected $table = 'app_payment_refunds';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'refund_no',
        'out_refund_no',
        'order_id',
        'project_id',
        'channel_id',
        'refund_amount',
        'total_amount',
        'reason',
        'channel_refund_no',
        'channel_error_code',
        'channel_error_msg',
        'refunded_at',
        'status',
    ];

    protected $casts = [
        'refund_amount' => 'float',
        'total_amount' => 'float',
        'refunded_at' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(PayOrder::class, 'order_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(PayProject::class, 'project_id');
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(PayChannelConfig::class, 'channel_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PayRefundLog::class, 'refund_id');
    }
}
