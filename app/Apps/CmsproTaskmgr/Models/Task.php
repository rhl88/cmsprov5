<?php

namespace App\Apps\CmsproTaskmgr\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $table = 'app_cmspro_taskmgr_tasks';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    // 任务类型
    public const TYPE_ARTISAN = 1;
    public const TYPE_SHELL = 2;
    public const TYPE_URL = 3;

    // 状态
    public const STATUS_DISABLED = 0;
    public const STATUS_ENABLED = 1;

    protected $fillable = [
        'name',
        'type',
        'command',
        'cron_expression',
        'status',
        'last_run_at',
        'next_run_at',
        'without_overlapping',
        'timeout',
        'description',
    ];

    protected $casts = [
        'type' => 'integer',
        'status' => 'integer',
        'without_overlapping' => 'integer',
        'timeout' => 'integer',
        'last_run_at' => 'datetime:Y-m-d H:i:s',
        'next_run_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 任务类型映射
     */
    public static function typeMap(): array
    {
        return [
            self::TYPE_ARTISAN => 'Artisan命令',
            self::TYPE_SHELL => 'Shell命令',
            self::TYPE_URL => 'URL请求',
        ];
    }

    /**
     * 获取类型名称
     */
    public function getTypeNameAttribute(): string
    {
        return self::typeMap()[$this->type] ?? '未知';
    }

    /**
     * 关联执行日志
     */
    public function logs(): HasMany
    {
        return $this->hasMany(TaskLog::class, 'task_id');
    }
}
