<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 原始采集数据模型
 */
class RawData extends BaseModel
{
    protected $table = 'app_cmspro_aistock_raw_data';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'platform_id',
        'platform_name',
        'keyword',
        'title',
        'content',
        'source_url',
        'view_count',
        'like_count',
        'comment_count',
        'share_count',
        'favorite_count',
        'author',
        'author_followers',
        'is_verified',
        'engagement_rate',
        'heat_score',
        'published_at',
        'raw_response',
        'is_analyzed',
        'crawl_task_id',
    ];

    protected $casts = [
        'platform_id' => 'integer',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'comment_count' => 'integer',
        'share_count' => 'integer',
        'favorite_count' => 'integer',
        'author_followers' => 'integer',
        'is_verified' => 'integer',
        'engagement_rate' => 'decimal:4',
        'heat_score' => 'integer',
        'is_analyzed' => 'integer',
        'crawl_task_id' => 'integer',
        'published_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联平台
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(Platform::class, 'platform_id');
    }

    /**
     * 关联采集任务
     */
    public function crawlTask(): BelongsTo
    {
        return $this->belongsTo(CrawlTask::class, 'crawl_task_id');
    }
}
