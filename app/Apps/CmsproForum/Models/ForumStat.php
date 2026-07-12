<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class ForumStat extends BaseModel
{
    protected $table = 'app_cmspro_forum_stats';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = ['stat_date', 'topic_count', 'reply_count', 'active_user_count', 'new_user_count'];

    protected $casts = [
        'stat_date' => 'date:Y-m-d',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];
}
