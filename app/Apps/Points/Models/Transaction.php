<?php

namespace App\Apps\Points\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends BaseModel
{
    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $table = 'app_points_transactions';

    protected $fillable = [
        'user_id',
        'points_type_id',
        'amount',
        'balance_before',
        'balance_after',
        'change_type',
        'source',
        'source_id',
        'description',
    ];

    protected $casts = [
        'amount' => 'integer',
        'balance_before' => 'integer',
        'balance_after' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function pointsType(): BelongsTo
    {
        return $this->belongsTo(PointsType::class, 'points_type_id');
    }
}
