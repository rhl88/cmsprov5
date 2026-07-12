<?php

namespace App\Models;

use App\Models\BaseModel;

class AppDependency extends BaseModel
{
    protected $table = 'app_dependencies';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_id',
        'depend_app_id',
        'depend_version',
    ];
}
