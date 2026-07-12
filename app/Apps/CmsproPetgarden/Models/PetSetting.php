<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;

class PetSetting extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_pet_settings';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'setting_type',
        'setting_value',
    ];

    protected $casts = [
        'setting_value' => 'json',
    ];
}
