<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class UserBadge extends BaseModel
{
    protected $table = 'app_cmspro_forum_user_badges';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'badge_id'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 用户
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    // 勋章
    public function badge()
    {
        return $this->belongsTo(Badge::class, 'badge_id');
    }
}
