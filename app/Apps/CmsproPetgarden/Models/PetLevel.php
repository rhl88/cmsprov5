<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;

class PetLevel extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_pet_levels';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'level',
        'min_exp',
        'max_exp',
    ];

    protected $casts = [
        'level' => 'integer',
        'min_exp' => 'integer',
        'max_exp' => 'integer',
    ];
}
