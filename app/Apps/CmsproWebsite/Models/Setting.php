<?php

namespace App\Apps\CmsproWebsite\Models;

use App\Models\BaseModel;

class Setting extends BaseModel
{
    protected $table = 'app_cmspro_website_settings';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'group', 'key', 'value', 'type',
    ];

    /**
     * 按配置组筛选
     */
    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    /**
     * 获取指定配置组的所有配置（键值对）
     */
    public static function getGroupSettings(string $group): array
    {
        return static::where('group', $group)
            ->pluck('value', 'key')
            ->toArray();
    }

    /**
     * 获取单个配置值
     */
    public static function getSetting(string $group, string $key, $default = null)
    {
        $setting = static::where('group', $group)->where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * 设置单个配置值
     */
    public static function setSetting(string $group, string $key, $value): void
    {
        static::updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value, 'update_time' => now()]
        );
    }

    /**
     * 获取配置分组下的关联分类ID列表
     * 优先读取 category_ids（JSON数组），回退到 category_parent_id（查子分类）
     *
     * @param string $group 配置分组名（如 'product' / 'news'）
     * @return int[] 分类ID数组
     */
    public static function getCategoryIds(string $group): array
    {
        // 新方式：直接读取已选分类ID
        $idsStr = static::getSetting($group, 'category_ids', '');
        if (!empty($idsStr)) {
            $ids = json_decode($idsStr, true);
            if (is_array($ids) && !empty($ids)) {
                return array_map('intval', $ids);
            }
        }

        // 兼容旧方式：通过 parent_id 查子分类
        $parentId = 0;
        if ($group === 'product') {
            $parentId = static::getSetting('home', 'product_category_parent_id', 0);
        } elseif ($group === 'news') {
            $parentId = static::getSetting('home', 'news_category_parent_id', 0);
        }

        if ($parentId > 0) {
            return \App\Models\ContentCategory::where('parent_id', $parentId)
                ->where('status', 1)
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->toArray();
        }

        return [];
    }
}
