<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;

/**
 * 采集关键词模型
 */
class Keyword extends BaseModel
{
    protected $table = 'app_cmspro_aistock_keywords';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'keyword',
        'category',
        'platform_ids',
        'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    /**
     * 获取关联的平台ID数组
     */
    public function getPlatformIdListAttribute(): array
    {
        if (empty($this->platform_ids)) {
            return [];
        }
        return array_filter(array_map('intval', explode(',', $this->platform_ids)));
    }

    /**
     * 判断关键词是否适用于指定平台
     */
    public function isForPlatform(int $platformId): bool
    {
        $ids = $this->platform_id_list;
        return empty($ids) || in_array($platformId, $ids);
    }
}
