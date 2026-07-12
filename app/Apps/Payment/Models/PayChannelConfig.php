<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayChannelConfig extends BaseModel
{
    protected $table = 'app_payment_channel_configs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'channel_id',
        'env',
        'config',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(PayChannel::class, 'channel_id');
    }
}
