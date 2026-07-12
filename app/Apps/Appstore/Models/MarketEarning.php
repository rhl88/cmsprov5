<?php

namespace App\Apps\Appstore\Models;

use DateTimeInterface;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketEarning extends BaseModel
{
    protected $table = 'app_appstore_earnings';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $fillable = [
        'developer_id',
        'purchase_id',
        'app_id',
        'app_name',
        'total_amount',
        'platform_rate',
        'platform_fee',
        'developer_income',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'platform_rate' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'developer_income' => 'decimal:2',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(MarketDeveloper::class, 'developer_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(MarketPurchase::class, 'purchase_id');
    }
}
