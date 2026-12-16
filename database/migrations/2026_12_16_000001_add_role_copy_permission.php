<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('admin_permissions')->where('code', 'admin.role.copy')->exists()) {
            $now = now();
            DB::table('admin_permissions')->insert([
                'name' => '复制角色',
                'code' => 'admin.role.copy',
                'module' => 'role',
                'app_id' => null,
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }

        $copyPermissionId = DB::table('admin_permissions')->where('code', 'admin.role.copy')->value('id');
        $storePermissionId = DB::table('admin_permissions')->where('code', 'admin.role.store')->value('id');
        if ($copyPermissionId && $storePermissionId) {
            // 已拥有「新增角色」权限的角色同步授予「复制角色」权限
            $roleIds = DB::table('admin_role_permissions')
                ->where('permission_id', $storePermissionId)
                ->pluck('role_id');
            foreach ($roleIds as $roleId) {
                $exists = DB::table('admin_role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $copyPermissionId)
                    ->exists();
                if (! $exists) {
                    DB::table('admin_role_permissions')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $copyPermissionId,
                        'create_time' => now(),
                        'update_time' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $permissionId = DB::table('admin_permissions')->where('code', 'admin.role.copy')->value('id');
        if ($permissionId) {
            DB::table('admin_role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('admin_permissions')->where('id', $permissionId)->delete();
        }
    }
};