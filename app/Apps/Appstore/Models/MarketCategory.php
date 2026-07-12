<?php

namespace App\Apps\Appstore\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class MarketCategory extends BaseModel
{
    protected $table = 'app_appstore_categories';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'code',
        'icon',
        'sort',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
    ];
}
