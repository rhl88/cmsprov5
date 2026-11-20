<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 论坛AI助理应用：机器人设置菜单改名「应用设置」并调整排序为最后
 *
 * 背景：应用 manifest 中该菜单 title 改为「应用设置」、order 改为 8（同级最后）。
 * 框架 AppInstallerService 升级同步仅更新 name/icon/path/code，保留 sort，
 * 故存量菜单的名称与排序需通过 migration 落地。
 *
 * 影响范围：仅 admin_menus 中 app_id=cmspro.forum_ai 且 code=admin_cmspro_forum_ai_bot 的记录。
 * 幂等性：按 app_id+code 精确匹配直接 update，重复执行无副作用。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_menus') || !Schema::hasColumn('admin_menus', 'code')) {
            return;
        }

        $payload = [
            'name' => '应用设置',
            'sort' => 8,
        ];
        if (Schema::hasColumn('admin_menus', 'update_time')) {
            $payload['update_time'] = now()->format('Y-m-d H:i:s');
        }

        DB::table('admin_menus')
            ->where('app_id', 'cmspro.forum_ai')
            ->where('code', 'admin_cmspro_forum_ai_bot')
            ->update($payload);
    }

    public function down(): void
    {
        if (!Schema::hasTable('admin_menus') || !Schema::hasColumn('admin_menus', 'code')) {
            return;
        }

        $payload = [
            'name' => '机器人设置',
            'sort' => 2,
        ];
        if (Schema::hasColumn('admin_menus', 'update_time')) {
            $payload['update_time'] = now()->format('Y-m-d H:i:s');
        }

        DB::table('admin_menus')
            ->where('app_id', 'cmspro.forum_ai')
            ->where('code', 'admin_cmspro_forum_ai_bot')
            ->update($payload);
    }
};
