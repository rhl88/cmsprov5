<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 存量库新增「渠道推荐」系统菜单（内容管理目录下，内容分类之后）。
 *
 * 全新安装由 AdminMenuSeeder 落地；本迁移覆盖已安装环境的菜单补齐与排序调整：
 * - 渠道推荐：sort=3（新增）
 * - 内容模型：sort 3→4（顺延，保持「内容分类 → 渠道推荐 → 内容模型」顺序）
 *
 * 幂等性：按 path 精确匹配，存在即跳过/仅调整排序，可重复执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_menus')) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');

        // 内容模型顺延到渠道推荐之后（按 path 匹配，不依赖固定 id）
        DB::table('admin_menus')
            ->whereNull('app_id')
            ->where('path', '/admin/content-model')
            ->where('terminal_type', 'admin')
            ->update(['sort' => 4, 'update_time' => $now]);

        // 渠道推荐菜单不存在时新增（id 交给自增，避免与存量应用菜单冲突）
        $exists = DB::table('admin_menus')
            ->whereNull('app_id')
            ->where('path', '/admin/content-tag')
            ->where('terminal_type', 'admin')
            ->exists();

        if ($exists) {
            return;
        }

        $parentId = DB::table('admin_menus')
            ->whereNull('app_id')
            ->where('name', '内容管理')
            ->where('terminal_type', 'admin')
            ->value('id');

        if (! $parentId) {
            return;
        }

        DB::table('admin_menus')->insert([
            'parent_id' => $parentId,
            'name' => '渠道推荐',
            'icon' => 'fa fa-tags',
            'path' => '/admin/content-tag',
            'component' => 'content/tag/index',
            'permission_code' => null,
            'type' => 2,
            'visible' => 1,
            'sort' => 3,
            'status' => 1,
            'terminal_type' => 'admin',
            'app_id' => null,
            'create_time' => $now,
            'update_time' => $now,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('admin_menus')) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');

        DB::table('admin_menus')
            ->whereNull('app_id')
            ->where('path', '/admin/content-tag')
            ->where('terminal_type', 'admin')
            ->delete();

        DB::table('admin_menus')
            ->whereNull('app_id')
            ->where('path', '/admin/content-model')
            ->where('terminal_type', 'admin')
            ->update(['sort' => 3, 'update_time' => $now]);
    }
};
