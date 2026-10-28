<?php

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 新增"主域名"配置项到基础配置分组
 *
 * - 在"非WWW跳转"(sort=4)之后插入"主域名"(sort=5)
 * - 后续配置项 sort 全部 +1，保持显示顺序符合预期
 * - 该配置项作为非WWW跳转的目标主域名，留空时回退 .env 的 APP_URL
 */
return new class extends Migration
{
    /** 主域名配置项的插入位置（紧随"非WWW跳转"之后） */
    private const TARGET_SORT = 5;

    public function up(): void
    {
        $basicGroupId = ConfigGroup::where('code', 'basic')->value('id');
        if (!$basicGroupId) {
            return;
        }

        // 幂等：已存在则跳过（新装站点的配置项由 ConfigItemSeeder 写入），
        // 避免重复执行时再次挪动后续配置项的 sort
        if (ConfigItem::where('code', 'main_domain')->exists()) {
            return;
        }

        // 先把 basic 分组中 sort >= 5 的项 sort + 1，腾出插入位置
        // 必须在插入新项之前执行，避免新项也被 + 1
        DB::table('config_items')
            ->where('group_id', $basicGroupId)
            ->where('sort', '>=', self::TARGET_SORT)
            ->increment('sort');

        ConfigItem::create([
            'group_id' => $basicGroupId,
            'name' => '主域名',
            'code' => 'main_domain',
            'value' => '',
            'type' => 'text',
            'options' => null,
            'tips' => '非WWW跳转的目标主域名，填写裸域名（如 cmspro.com），系统会自动跳转到 www 主域名；留空则使用 .env 的 APP_URL。',
            'sort' => self::TARGET_SORT,
            'status' => 1,
        ]);
    }

    public function down(): void
    {
        $basicGroupId = ConfigGroup::where('code', 'basic')->value('id');
        if (!$basicGroupId) {
            return;
        }

        // 先删除新项；未实际删除（如新装站点由 seeder 提供）时不做 sort 回退
        if (! ConfigItem::where('code', 'main_domain')->delete()) {
            return;
        }

        // 再把 basic 分组中 sort > 5 的项 sort - 1，恢复原顺序
        DB::table('config_items')
            ->where('group_id', $basicGroupId)
            ->where('sort', '>', self::TARGET_SORT)
            ->decrement('sort');
    }
};