<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 采集任务日志模型
 */
class CrawlTask extends BaseModel
{
    protected $table = 'app_cmspro_aistock_crawl_tasks';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 任务状态
    public const STATUS_PENDING = 0;
    public const STATUS_RUNNING = 1;
    public const STATUS_SUCCESS = 2;
    public const STATUS_FAILED = 3;

    protected $fillable = [
        'platform_id',
        'platform_name',
        'keyword',
        'status',
        'request_url',
        'request_headers',
        'request_params',
        'response_code',
        'response_body',
        'data_count',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'platform_id' => 'integer',
        'status' => 'integer',
        'response_code' => 'integer',
        'data_count' => 'integer',
        'started_at' => 'datetime:Y-m-d H:i:s',
        'finished_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 获取状态文本
     */
    public function getStatusTextAttribute(): string
    {
        $statuses = [
            self::STATUS_PENDING => '待执行',
            self::STATUS_RUNNING => '执行中',
            self::STATUS_SUCCESS => '成功',
            self::STATUS_FAILED => '失败',
        ];
        return $statuses[$this->status] ?? '未知';
    }

    /**
     * 关联平台
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class, 'platform_id');
    }

    /**
     * 关联采集数据
     */
    public function rawData(): HasMany
    {
        return $this->hasMany(RawData::class, 'crawl_task_id');
    }
}
