<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 为 admin_users 表添加 theme_settings 字段（JSON），实现后台界面主题按管理员隔离存储。
 *
 * 读取优先级：管理员个人设置（theme_settings）> config_items 系统级值 > 代码内置默认值。
 * 管理员 A 的个人设置不再写入 config_items，因此不会影响管理员 B。
 *
 * 等价 MySQL SQL（升级）:
 *   ALTER TABLE `admin_users`
 *     ADD COLUMN `theme_settings` JSON NULL COMMENT '后台界面主题设置（个人）' AFTER `remember_token`;
 *
 * 回滚 SQL:
 *   ALTER TABLE `admin_users` DROP COLUMN `theme_settings`;
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->json('theme_settings')->nullable()->after('remember_token')->comment('后台界面主题设置（个人）');
        });
    }

    public function down(): void
    {
        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropColumn('theme_settings');
        });
    }
};
