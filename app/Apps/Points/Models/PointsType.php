<?php

namespace App\Apps\Points\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class PointsType extends BaseModel
{
    protected $table = 'app_points_types';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'code',
        'unit',
        'sort',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
        'sort' => 'integer',
    ];
}
