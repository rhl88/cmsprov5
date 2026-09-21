<?php

namespace App\Models;

/**
 * 后台通知已读记录模型（notification_id + user_id 唯一）。
 */
class AdminNotificationRead extends BaseModel
{
    protected $table = 'admin_notification_reads';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $fillable = [
        'notification_id',
        'user_id',
        'create_time',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];
}
