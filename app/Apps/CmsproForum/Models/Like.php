<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Like extends BaseModel
{
    protected $table = 'app_cmspro_forum_likes';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'likeable_id', 'likeable_type'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 多态关联：点赞目标
    public function likeable()
    {
        return $this->morphTo();
    }

    // 用户
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
