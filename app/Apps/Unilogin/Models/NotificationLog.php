<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;

class NotificationLog extends BaseModel
{
    protected $table = 'app_unilogin_notification_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'type',
        'recipient',
        'subject',
        'content',
        'template_code',
        'status',
        'retry_count',
        'max_retries',
        'error',
    ];

    protected $casts = [
        'retry_count' => 'integer',
        'max_retries' => 'integer',
    ];
}
