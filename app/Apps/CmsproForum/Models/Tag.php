<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Tag extends BaseModel
{
    protected $table = 'app_cmspro_forum_tags';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['name', 'slug', 'topic_count'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 帖子
    public function topics()
    {
        return $this->belongsToMany(Topic::class, 'app_cmspro_forum_topic_tags', 'tag_id', 'topic_id');
    }
}
