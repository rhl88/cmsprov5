<?php

namespace App\Apps\Payment\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayProjectChannel extends BaseModel
{
    protected $table = 'app_payment_project_channels';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'project_id',
        'channel_id',
        'config',
        'rate',
        'daily_limit',
        'single_min',
        'single_max',
        'status',
    ];

    protected $casts = [
        'rate' => 'float',
        'daily_limit' => 'float',
        'single_min' => 'float',
        'single_max' => 'float',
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
}
