<?php

namespace App\Apps\Appstore\Models;

use DateTimeInterface;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketPurchase extends BaseModel
{
    protected $table = 'app_appstore_purchases';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'admin_id',
        'user_id',
        'app_id',
        'app_version',
        'price',
        'pay_order_no',
        'out_trade_no',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'status' => 'integer',
        'paid_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function app(): BelongsTo
    {
        return $this->belongsTo(MarketApp::class, 'app_id', 'app_id');
    }
}
