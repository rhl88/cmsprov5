<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Category extends BaseModel
{
    protected $table = 'app_cmspro_forum_categories';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['parent_id', 'name', 'slug', 'description', 'icon', 'sort', 'topic_count', 'reply_count', 'status'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    // 父版块
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // 子版块
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort');
    }

    // 版块分类
    public function classifications()
    {
        return $this->hasMany(Classification::class, 'category_id')->orderBy('sort');
    }

    // 帖子
    public function topics()
    {
        return $this->hasMany(Topic::class, 'category_id');
    }
}
