<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;

/**
 * 个股池模型
 */
class StockPool extends BaseModel
{
    protected $table = 'app_cmspro_aistock_stock_pool';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 入选来源
    public const SOURCE_AI = 'ai';
    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'stock_code',
        'stock_name',
        'concept',
        'heat_score',
        'source',
        'ai_reason',
        'is_monitoring',
        'status',
        'in_pool_date',
        'out_pool_date',
    ];

    protected $casts = [
        'heat_score' => 'integer',
        'is_monitoring' => 'integer',
        'status' => 'integer',
        'in_pool_date' => 'date:Y-m-d',
        'out_pool_date' => 'date:Y-m-d',
    ];

    /**
     * 获取来源文本
     */
    public function getSourceTextAttribute(): string
    {
        $sources = [
            self::SOURCE_AI => 'AI筛选',
            self::SOURCE_MANUAL => '手动添加',
        ];
        return $sources[$this->source] ?? '未知';
    }

    /**
     * 作用域：在池中的个股
     */
    public function scopeInPool($query)
    {
        return $query->where('status', 1);
    }

    /**
     * 作用域：正在监控的个股
     */
    public function scopeMonitoring($query)
    {
        return $query->where('is_monitoring', 1)->where('status', 1);
    }
}
