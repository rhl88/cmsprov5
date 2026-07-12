<?php

namespace App\Apps\Points\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Account extends BaseModel
{
    protected $table = 'app_points_accounts';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function getBalances(): array
    {
        $pointsTypes = PointsType::where('status', 1)->orderBy('sort')->get();
        $balances = [];
        foreach ($pointsTypes as $type) {
            $column = 'score_' . $type->code;
            $balances[] = [
                'type_id' => $type->id,
                'type_name' => $type->name,
                'code' => $type->code,
                'unit' => $type->unit,
                'balance' => isset($this->$column) ? (int) $this->$column : 0,
            ];
        }
        return $balances;
    }
}
