<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;

class Setting extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_settings';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'setting_key',
        'setting_value',
    ];
}
