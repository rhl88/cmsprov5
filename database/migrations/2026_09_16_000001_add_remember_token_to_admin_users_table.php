<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 为 admin_users 表添加 remember_token 字段，支撑后台"记住登录状态"功能。
 *
 * 等价 MySQL SQL（升级）:
 *   ALTER TABLE `admin_users`
 *     ADD COLUMN `remember_token` VARCHAR(100) NULL DEFAULT NULL
 *     COMMENT '记住我Token' AFTER `password_changed_at`;
 *
 * 回滚 SQL:
 *   ALTER TABLE `admin_users` DROP COLUMN `remember_token`;
 */
return new class extends Migration
{
    public function up(): void
    {
        // admin_users 表缺少 remember_token 字段，启用"记住我"时 Auth::attempt(..., true) 写入会报错
        Schema::table('admin_users', function (Blueprint $table) {
            $table->rememberToken()->after('password_changed_at')->comment('记住我Token');
        });
    }

    public function down(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropColumn('remember_token');
        });
    }
};
