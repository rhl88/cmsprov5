<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskCompletion extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_task_completions';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'task_id',
        'student_id',
        'status',
        'submission_time',
        'review_time',
        'reviewer_id',
    ];

    protected $casts = [
        'task_id' => 'integer',
        'student_id' => 'integer',
        'submission_time' => 'datetime:Y-m-d H:i:s',
        'review_time' => 'datetime:Y-m-d H:i:s',
        'reviewer_id' => 'integer',
    ];

    /**
     * 所属任务
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    /**
     * 所属学生
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * 审核人
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(ParentModel::class, 'reviewer_id');
    }
}
