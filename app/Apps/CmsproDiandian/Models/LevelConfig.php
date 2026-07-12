<?php

namespace App\Apps\CmsproDiandian\Models;

use App\Models\BaseModel;

class LevelConfig extends BaseModel
{
    protected $table = 'app_cmspro_diandian_level_config';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'level_id',
        'name',
        'icon',
        'scale',
        'score',
        'output',
        'jump_prob',
        'color',
        'status',
    ];

    protected $casts = [
        'level_id' => 'integer',
        'score' => 'integer',
        'output' => 'integer',
        'scale' => 'float',
        'jump_prob' => 'float',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'status' => 'integer',
    ];
}
