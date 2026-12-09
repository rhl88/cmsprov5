<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 回填 admin_permissions.module
 *
 * 背景：admin_permissions.module 列允许为空（NULL 表示未分组），框架安装器与应用升级脚本
 * 约定统一写入 module = app_id。部分应用的自建 syncPermissions() 漏写 module，产生 module 为
 * NULL 的权限记录，导致角色“分配权限”页调用 RoleService::getModuleDisplayName() 时报 TypeError。
 *
 * 处理：凡 app_id 存在而 module 为空的记录，按约定回填为 app_id。幂等，可重复执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_permissions') || ! Schema::hasColumn('admin_permissions', 'module')) {
            return;
        }

        DB::table('admin_permissions')
            ->whereNull('module')
            ->whereNotNull('app_id')
            ->update(['module' => DB::raw('app_id')]);
    }

    /**
     * 修复型数据迁移：无法区分原始 NULL 与新回填值，不做回滚。
     */
    public function down(): void
    {
        //
    }
};
