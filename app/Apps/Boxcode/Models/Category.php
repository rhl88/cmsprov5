<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class Category extends BaseModel
{
    protected $table = 'app_boxcode_categories';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'slug', 'description', 'icon', 'platform',
        'parent_id', 'sort_order', 'status',
    ];

    protected $casts = [
        'status' => 'integer',
        'sort_order' => 'integer',
        'parent_id' => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function software()
    {
        return $this->hasMany(Software::class, 'category_id');
    }
}
