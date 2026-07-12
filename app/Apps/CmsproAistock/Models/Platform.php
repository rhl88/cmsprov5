<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 采集平台模型
 */
class Platform extends BaseModel
{
    protected $table = 'app_cmspro_aistock_platforms';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 平台类型
    public const TYPE_FINANCE_API = 1;
    public const TYPE_SOCIAL_MEDIA = 2;
    public const TYPE_NEWS = 3;
    public const TYPE_OTHER = 4;

    protected $fillable = [
        'name',
        'code',
        'type',
        'api_url',
        'api_method',
        'api_headers',
        'api_params',
        'parse_rule',
        'crawl_interval',
        'status',
        'last_crawled_at',
    ];

    protected $casts = [
        'type' => 'integer',
        'crawl_interval' => 'integer',
        'status' => 'integer',
        'last_crawled_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 获取平台类型文本
     */
    public function getTypeTextAttribute(): string
    {
        $types = [
            self::TYPE_FINANCE_API => '财经API',
            self::TYPE_SOCIAL_MEDIA => '社交媒体',
            self::TYPE_NEWS => '新闻资讯',
            self::TYPE_OTHER => '其他',
        ];
        return $types[$this->type] ?? '未知';
    }

    /**
     * 判断是否需要采集
     */
    public function needCrawl(): bool
    {
        if ($this->status !== 1) {
            return false;
        }
        if (empty($this->last_crawled_at)) {
            return true;
        }
        $intervalMinutes = $this->crawl_interval;
        return $this->last_crawled_at->addMinutes($intervalMinutes)->isPast();
    }

    /**
     * 关联采集任务
     */
    public function crawlTasks(): HasMany
    {
        return $this->hasMany(CrawlTask::class, 'platform_id');
    }
}
