<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Favorite extends BaseModel
{
    protected $table = 'app_cmspro_forum_favorites';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'topic_id'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 用户
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    // 帖子
    public function topic()
    {
        return $this->belongsTo(Topic::class, 'topic_id');
    }
}
