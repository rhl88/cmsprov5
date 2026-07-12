<?php

namespace App\Apps\CmsproTaskmgr\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskLog extends Model
{
    protected $table = 'app_cmspro_taskmgr_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    // 执行状态
    public const STATUS_FAILED = 0;
    public const STATUS_SUCCESS = 1;
    public const STATUS_PROCESSING = 2;

    protected $fillable = [
        'task_id',
        'status',
        'output',
        'error',
        'start_at',
        'end_at',
        'duration',
    ];

    protected $casts = [
        'status' => 'integer',
        'duration' => 'integer',
        'start_at' => 'datetime:Y-m-d H:i:s',
        'end_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联任务
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }
}
