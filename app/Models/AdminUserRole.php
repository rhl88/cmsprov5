<?php

namespace App\Models;

use App\Models\BaseModel;

class AdminUserRole extends BaseModel
{
    protected $table = 'admin_user_roles';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'role_id',
    ];
}
