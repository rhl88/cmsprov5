<?php

namespace App\Models;

use App\Models\BaseModel;

class AdminMenuTerminal extends BaseModel
{
    protected $table = 'admin_menu_terminals';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'type',
        'name',
        'description',
        'sort',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
        'sort' => 'integer',
    ];
}
