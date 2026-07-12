<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;

/**
 * 午盘总结模型
 */
class DailySummary extends BaseModel
{
    protected $table = 'app_cmspro_aistock_daily_summaries';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 状态
    public const STATUS_DRAFT = 0;    // 草稿
    public const STATUS_PUBLISHED = 1; // 已发布

    protected $fillable = [
        'summary_date',
        'market_direction',
        'ai_analysis',
        'human_comment',
        'hot_concepts',
        'risk_warning',
        'status',
        'author_id',
    ];

    protected $casts = [
        'status' => 'integer',
        'author_id' => 'integer',
        'summary_date' => 'date:Y-m-d',
    ];

    /**
     * 获取状态文本
     */
    public function getStatusTextAttribute(): string
    {
        $statuses = [
            self::STATUS_DRAFT => '草稿',
            self::STATUS_PUBLISHED => '已发布',
        ];
        return $statuses[$this->status] ?? '未知';
    }

    /**
     * 获取热门概念数组
     */
    public function getHotConceptListAttribute(): array
    {
        if (empty($this->hot_concepts)) {
            return [];
        }
        return array_filter(explode(',', $this->hot_concepts));
    }

    /**
     * 作用域：已发布
     */
    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }
}
