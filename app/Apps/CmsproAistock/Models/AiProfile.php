<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;

/**
 * AI配置档案模型 - 支持多套AI服务配置保存与切换
 */
class AiProfile extends BaseModel
{
    protected $table = 'app_cmspro_aistock_ai_profiles';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'provider',
        'base_url',
        'api_key',
        'model',
        'temperature',
        'is_active',
        'status',
    ];

    protected $casts = [
        'is_active' => 'integer',
        'status' => 'integer',
        'temperature' => 'decimal:2',
    ];

    /**
     * 获取当前激活的AI配置
     */
    public static function getActive(): ?self
    {
        return static::where('is_active', 1)->where('status', 1)->first();
    }

    /**
     * 设为当前激活配置（同时取消其他激活状态）
     */
    public function activate(): void
    {
        static::where('id', '!=', $this->id)->update(['is_active' => 0]);
        $this->update(['is_active' => 1]);
    }
}
