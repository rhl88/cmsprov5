<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;

class PointsRule extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_points_rules';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'type',
        'points',
        'experience',
        'happiness',
        'description',
        'scope',
        'creator_id',
        'status',
    ];

    protected $casts = [
        'points' => 'integer',
        'experience' => 'integer',
        'happiness' => 'integer',
        'creator_id' => 'integer',
        'status' => 'integer',
    ];
}
