<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskRewardLadder extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_task_reward_ladders';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'task_id',
        'min_time',
        'max_time',
        'points',
    ];

    protected $casts = [
        'task_id' => 'integer',
        'min_time' => 'integer',
        'max_time' => 'integer',
        'points' => 'integer',
    ];

    /**
     * 所属任务
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }
}
