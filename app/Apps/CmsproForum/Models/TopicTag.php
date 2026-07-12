<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class TopicTag extends BaseModel
{
    protected $table = 'app_cmspro_forum_topic_tags';
    public const CREATED_AT = null;
    public const UPDATED_AT = null;

    protected $fillable = ['topic_id', 'tag_id'];
}
