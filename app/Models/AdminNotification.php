<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 后台通知模型（推送型通知）。
 *
 * app_id 为空表示系统通知；已读状态按管理员独立存储于 admin_notification_reads。
 */
class AdminNotification extends BaseModel
{
    protected $table = 'admin_notifications';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_id',
        'level',
        'title',
        'content',
        'link',
        'permission_code',
        'create_time',
        'update_time',
    ];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function reads(): HasMany
    {
        return $this->hasMany(AdminNotificationRead::class, 'notification_id');
    }
}
