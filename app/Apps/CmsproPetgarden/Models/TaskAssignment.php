<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskAssignment extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_task_assignments';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'task_id',
        'student_id',
        'status',
        'time_slot',
    ];

    protected $casts = [
        'task_id' => 'integer',
        'student_id' => 'integer',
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
}
