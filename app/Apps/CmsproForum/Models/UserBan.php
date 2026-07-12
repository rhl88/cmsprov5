<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class UserBan extends BaseModel
{
    protected $table = 'app_cmspro_forum_user_bans';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['user_id', 'admin_id', 'reason', 'expired_at'];

    protected $casts = [
        'expired_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 被禁言用户
     */
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    /**
     * 操作管理员
     */
    public function admin()
    {
        return $this->belongsTo(\App\Models\User::class, 'admin_id');
    }

    /**
     * 判断是否仍在禁言期内
     */
    public function isActive(): bool
    {
        if ($this->expired_at === null) {
            return true;
        }
        return now()->lt($this->expired_at);
    }

    /**
     * 查询用户是否被禁言（有效期内）
     */
    public static function isUserBanned(int $userId): bool
    {
        return static::where('user_id', $userId)
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->exists();
    }
}
