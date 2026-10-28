<?php

use App\Models\ConfigItem;
use Illuminate\Database\Migrations\Migration;

/**
 * 调整基础配置分组(basic)内配置项的排序
 *
 * - 将"默认时区"(default_timezone) 上移至"版权信息"(site_copyright) 上方显示
 * - 同步后移其后的版权信息/备案号/统计代码，使 sort 递增、无冲突
 */
return new class extends Migration
{
    /** code => 新 sort */
    private const SORTS = [
        'default_timezone' => 6,
        'site_copyright' => 7,
        'site_icp' => 8,
        'site_analytics' => 9,
    ];

    /** code => 调整前旧 sort（用于回滚） */
    private const PREVIOUS_SORTS = [
        'default_timezone' => 8,
        'site_copyright' => 6,
        'site_icp' => 7,
        'site_analytics' => 8,
    ];

    public function up(): void
    {
        foreach (self::SORTS as $code => $sort) {
            ConfigItem::where('code', $code)->update(['sort' => $sort]);
        }
    }

    public function down(): void
    {
        foreach (self::PREVIOUS_SORTS as $code => $sort) {
            ConfigItem::where('code', $code)->update(['sort' => $sort]);
        }
    }
};