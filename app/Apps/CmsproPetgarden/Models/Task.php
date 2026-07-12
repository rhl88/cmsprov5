<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Task extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_tasks';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'parent_id',
        'name',
        'description',
        'category_id',
        'image_url',
        'cycle_type',
        'cycle_details',
        'base_duration',
        'status',
        'visible_students',
        'limit_enabled',
        'max_claim_count',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'category_id' => 'integer',
        'cycle_details' => 'array',
        'base_duration' => 'integer',
        'status' => 'integer',
        'visible_students' => 'array',
        'limit_enabled' => 'integer',
        'max_claim_count' => 'integer',
    ];

    /**
     * 所属家长
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ParentModel::class, 'parent_id');
    }

    /**
     * 所属分类
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TaskCategory::class, 'category_id');
    }

    /**
     * 任务奖励
     */
    public function reward(): HasOne
    {
        return $this->hasOne(TaskReward::class, 'task_id');
    }

    /**
     * 奖励阶梯
     */
    public function rewardLadders(): HasMany
    {
        return $this->hasMany(TaskRewardLadder::class, 'task_id');
    }

    /**
     * 任务分配
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(TaskAssignment::class, 'task_id');
    }

    /**
     * 任务完成记录
     */
    public function completions(): HasMany
    {
        return $this->hasMany(TaskCompletion::class, 'task_id');
    }
}
