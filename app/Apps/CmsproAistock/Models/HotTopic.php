<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;

/**
 * 热点排名模型
 */
class HotTopic extends BaseModel
{
    protected $table = 'app_cmspro_aistock_hot_topics';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'title',
        'concept',
        'heat_score',
        'stock_codes',
        'source_count',
        'analysis_result',
        'analysis_date',
        'rank',
        'status',
    ];

    protected $casts = [
        'heat_score' => 'integer',
        'source_count' => 'integer',
        'rank' => 'integer',
        'status' => 'integer',
        'analysis_date' => 'date:Y-m-d',
    ];

    /**
     * 获取关联个股代码数组
     */
    public function getStockCodeListAttribute(): array
    {
        if (empty($this->stock_codes)) {
            return [];
        }
        return array_filter(explode(',', $this->stock_codes));
    }

    /**
     * 热度等级
     */
    public function getHeatLevelAttribute(): string
    {
        if ($this->heat_score >= 80) {
            return '极高';
        } elseif ($this->heat_score >= 60) {
            return '高';
        } elseif ($this->heat_score >= 40) {
            return '中';
        } else {
            return '低';
        }
    }
}
