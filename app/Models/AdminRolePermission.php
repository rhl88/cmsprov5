<?php

namespace App\Models;

use App\Models\BaseModel;

class AdminRolePermission extends BaseModel
{
    protected $table = 'admin_role_permissions';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    public $timestamps = true;

    protected $fillable = [
        'role_id',
        'permission_id',
    ];
}
