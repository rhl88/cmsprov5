<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 在「桌面工具」分类下按类型创建子分类
 *
 * 将文件操作、进程管理、Windows 服务、系统工具四类桌面端节点应用
 * 从「桌面工具」顶级分类挪到各自的子分类下。
 * 浏览器子分类已在 000003 迁移中创建，此处补充其余四个子分类。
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

        $desktopClass = DB::table($classTable)
            ->where('name', '桌面工具')
            ->where('parent_id', 0)
            ->first();
        if (!$desktopClass) {
            return;
        }
        $desktopClassId = $desktopClass->id;

        // 子分类定义：[名称, sort, alias 前缀]
        $subClasses = [
            ['文件操作', 2, 'desk_file_%'],
            ['进程管理', 3, 'desk_process_%'],
            ['Windows服务', 4, 'desk_service_%'],
            ['系统工具', 5, 'desk_system_%'],
        ];

        foreach ($subClasses as [$name, $sort, $aliasPattern]) {
            // 幂等：子分类已存在则跳过
            $existing = DB::table($classTable)
                ->where('name', $name)
                ->where('parent_id', $desktopClassId)
                ->first();
            if ($existing) {
                continue;
            }

            $subClassId = DB::table($classTable)->insertGetId([
                'parent_id' => $desktopClassId,
                'name' => $name,
                'sort' => $sort,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);

            // 对应节点挪到子分类下（alias LIKE 匹配，排除已归类的 desk_browser_*）
            DB::table($appTable)
                ->where('alias', 'like', $aliasPattern)
                ->update([
                    'class_id' => $subClassId,
                    'update_time' => $now,
                ]);
        }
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

        // 四个子分类的节点回挪到顶级分类
        $subNames = ['文件操作', '进程管理', 'Windows服务', '系统工具'];
        foreach ($subNames as $name) {
            $sub = DB::table($classTable)
                ->where('name', $name)
                ->where('parent_id', $desktopClassId)
                ->first();
            if ($sub) {
                DB::table($appTable)
                    ->where('class_id', $sub->id)
                    ->update(['class_id' => $desktopClassId, 'update_time' => $now]);
                DB::table($classTable)->where('id', $sub->id)->delete();
            }
        }
    }
};
