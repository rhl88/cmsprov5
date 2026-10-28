<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 系统菜单路径修复迁移
 *
 * admin_menus 系统菜单（app_id 为 NULL）的 path 此前存储的是 /system/*，
 * 与实际路由前缀 /admin 不符（routes/web.php 中后台路由均为 admin 前缀），
 * 仅靠 ConfigController 的 $pathMap 运行时映射兼容。
 * 本迁移将存量数据直接修正为实际路由路径。
 *
 * 影响范围：仅 app_id 为 NULL 的系统菜单；应用菜单不受影响。
 * 幂等性：按 path 精确匹配更新，重复执行无副作用。
 */
return new class extends Migration
{
    public function up(): void
    {
        $pathMap = [
            '/system/user' => '/admin/user',
            '/system/role' => '/admin/role',
            '/system/menu' => '/admin/menu',
            '/system/config' => '/admin/config',
            '/system/setting' => '/admin/setting',
            '/system/attachment' => '/admin/attachment',
            '/system/log' => '/admin/log',
            '/system/operation-log' => '/admin/operation-log',
            '/system/database' => '/admin/database',
        ];

        foreach ($pathMap as $from => $to) {
            DB::table('admin_menus')
                ->whereNull('app_id')
                ->where('path', $from)
                ->where('terminal_type', 'admin')
                ->update([
                    'path' => $to,
                    'update_time' => now()->format('Y-m-d H:i:s'),
                ]);
        }
    }

    public function down(): void
    {
        // 数据修复不可逆，不做还原操作
    }
};
