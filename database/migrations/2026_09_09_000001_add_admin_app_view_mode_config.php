<?php

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Database\Migrations\Migration;

/**
 * 新增"应用管理默认显示模式"配置项到基础配置分组
 *
 * - 用于后台应用管理页（admin/app）的卡片/列表显示模式，全局共享，切换后保存到系统
 * - options 与系统设置页 select 渲染格式一致：[{value, label}]
 */
return new class extends Migration
{
    public function up(): void
    {
        // basic 组由安装器写入；测试库仅有迁移链，组不存在时兜底创建，保证迁移自洽
        $basicGroupId = ConfigGroup::updateOrCreate(
            ['code' => 'basic'],
            ['name' => '基础配置', 'sort' => 0, 'status' => 1]
        )->id;

        ConfigItem::updateOrCreate(
            ['code' => 'admin_app_view_mode'],
            [
                'group_id' => $basicGroupId,
                'name' => '应用管理显示模式',
                'value' => 'card',
                'type' => 'select',
                // 模型 $casts 将 options 转为 array，此处直接传数组即可（勿手动 json_encode）
                'options' => [
                    ['value' => 'card', 'label' => '卡片'],
                    ['value' => 'list', 'label' => '列表'],
                ],
                'tips' => '后台应用管理页的默认显示方式（卡片/列表），切换显示模式后会自动保存。',
                'sort' => 100,
                'status' => 1,
            ]
        );
    }

    public function down(): void
    {
        ConfigItem::where('code', 'admin_app_view_mode')->delete();
    }
};
