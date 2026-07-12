<?php

namespace App\Models;

use App\Models\BaseModel;

class AdminRoleMenu extends BaseModel
{
    protected $table = 'admin_role_menus';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    public $timestamps = true;

    protected $fillable = [
        'role_id',
        'menu_id',
    ];
}
