<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Follow extends BaseModel
{
    protected $table = 'app_cmspro_forum_follows';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'followable_id', 'followable_type'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 多态关联：关注目标
    public function followable()
    {
        return $this->morphTo();
    }

    // 关注者
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
