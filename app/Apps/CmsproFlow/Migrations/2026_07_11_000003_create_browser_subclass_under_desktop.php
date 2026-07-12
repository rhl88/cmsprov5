<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 在「桌面工具」分类下新增「浏览器」子分类
 *
 * 将 12 个浏览器自动化节点应用（desk_browser_*）从「桌面工具」顶级分类
 * 挪到新增的「浏览器」子分类下，便于在设计器和后台管理中分组展示。
 */
return new class extends Migration
{
    public function up(): void
    {
        $classTable = 'app_cmspro_flow_node_app_classes';
        $appTable = 'app_cmspro_flow_node_apps';

        if (!Schema::hasTable($classTable) || !Schema::hasTable($appTable)) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');

        // 定位「桌面工具」顶级分类
        $desktopClass = DB::table($classTable)
            ->where('name', '桌面工具')
            ->where('parent_id', 0)
            ->first();
        if (!$desktopClass) {
            return;
        }
        $desktopClassId = $desktopClass->id;

        // 幂等：子分类已存在则跳过
        $browserClass = DB::table($classTable)
            ->where('name', '浏览器')
            ->where('parent_id', $desktopClassId)
            ->first();
        if ($browserClass) {
            return;
        }

        // 新增「浏览器」子分类
        $browserClassId = DB::table($classTable)->insertGetId([
            'parent_id' => $desktopClassId,
            'name' => '浏览器',
            'sort' => 1,
            'status' => 1,
            'create_time' => $now,
            'update_time' => $now,
        ]);

        // 将浏览器节点应用挪到子分类下
        DB::table($appTable)
            ->where('alias', 'like', 'desk_browser_%')
            ->update([
                'class_id' => $browserClassId,
                'update_time' => $now,
            ]);
    }

    public function down(): void
    {
        $classTable = 'app_cmspro_flow_node_app_classes';
        $appTable = 'app_cmspro_flow_node_apps';

        if (!Schema::hasTable($classTable) || !Schema::hasTable($appTable)) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');

        $desktopClass = DB::table($classTable)
            ->where('name', '桌面工具')
            ->where('parent_id', 0)
            ->first();
        if (!$desktopClass) {
            return;
        }
        $desktopClassId = $desktopClass->id;

        $browserClass = DB::table($classTable)
            ->where('name', '浏览器')
            ->where('parent_id', $desktopClassId)
            ->first();
        if (!$browserClass) {
            return;
        }

        // 节点应用回挪到顶级「桌面工具」分类
        DB::table($appTable)
            ->where('class_id', $browserClass->id)
            ->update([
                'class_id' => $desktopClassId,
                'update_time' => $now,
            ]);

        // 删除「浏览器」子分类
        DB::table($classTable)
            ->where('id', $browserClass->id)
            ->delete();
    }
};
