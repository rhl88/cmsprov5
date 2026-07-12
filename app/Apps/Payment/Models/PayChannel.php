<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayChannel extends BaseModel
{
    protected $table = 'app_payment_channels';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'code',
        'name',
        'icon',
        'config_schema',
        'status',
        'sort',
    ];

    protected $casts = [
        'config_schema' => 'array',
        'status' => 'integer',
        'sort' => 'integer',
    ];

    public function configs(): HasMany
    {
        return $this->hasMany(PayChannelConfig::class, 'channel_id');
    }
}
