<?php

namespace App\Apps\Points\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointsRule extends BaseModel
{
    protected $table = 'app_points_rules';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'event',
        'points_type_id',
        'amount',
        'daily_limit',
        'interval_seconds',
        'description',
        'sort',
        'status',
    ];

    protected $casts = [
        'points_type_id' => 'integer',
        'amount' => 'integer',
        'daily_limit' => 'integer',
        'interval_seconds' => 'integer',
        'sort' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 关联积分类型
     */
    public function pointsType(): BelongsTo
    {
        return $this->belongsTo(PointsType::class, 'points_type_id');
    }
}
