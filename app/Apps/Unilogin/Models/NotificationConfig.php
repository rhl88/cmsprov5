<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;

class NotificationConfig extends BaseModel
{
    protected $table = 'app_unilogin_notification_configs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'type',
        'config',
    ];

    protected $casts = [
        'config' => 'array',
    ];
}
