<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskCategory extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_task_categories';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'parent_id',
        'name',
    ];

    protected $casts = [
        'parent_id' => 'integer',
    ];

    /**
     * 上级分类
     */
    public function parentCategory(): BelongsTo
    {
        return $this->belongsTo(TaskCategory::class, 'parent_id');
    }

    /**
     * 子分类
     */
    public function children(): HasMany
    {
        return $this->hasMany(TaskCategory::class, 'parent_id');
    }

    /**
     * 分类下的任务
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'category_id');
    }
}
