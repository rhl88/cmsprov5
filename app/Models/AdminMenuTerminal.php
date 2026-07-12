<?php

namespace App\Models;

use App\Models\BaseModel;

class AdminMenuTerminal extends BaseModel
{
    protected $table = 'admin_menu_terminals';

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = 'updated_at';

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
