<?php

namespace App\Apps\Payclient\Models;

use App\Models\BaseModel;

class PayClientConfig extends BaseModel
{
    protected $table = 'app_payclient_config';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'config_key',
        'config_value',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];
}
