<?php

namespace App\Apps\CmsproForum\Models;

use App\Models\BaseModel;

class Classification extends BaseModel
{
    protected $table = 'app_cmspro_forum_category_classifications';
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['category_id', 'name', 'sort', 'status'];

    protected $casts = [
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 所属版块
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * 该分类下的帖子
     */
    public function topics()
    {
        return $this->hasMany(Topic::class, 'classification_id');
    }
}
