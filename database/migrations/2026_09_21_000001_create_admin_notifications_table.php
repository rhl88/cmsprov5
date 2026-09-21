<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建后台通知表（推送型通知）。
 *
 * 系统功能与应用均可通过 NotificationService::push() 写入；已读状态
 * 按管理员独立记录在 admin_notification_reads 表。
 *
 * 等价 MySQL SQL（升级）:
 *   CREATE TABLE `admin_notifications` (
 *     `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 *     `app_id` VARCHAR(100) NULL COMMENT '来源应用标识，NULL=系统通知',
 *     `level` VARCHAR(20) NOT NULL DEFAULT 'info' COMMENT '级别：info/success/warning/error',
 *     `title` VARCHAR(100) NOT NULL COMMENT '标题',
 *     `content` VARCHAR(500) NULL COMMENT '摘要内容',
 *     `link` VARCHAR(255) NULL COMMENT '跳转相对路径',
 *     `permission_code` VARCHAR(100) NULL COMMENT '权限码，NULL=全员可见',
 *     `create_time` TIMESTAMP NULL DEFAULT NULL,
 *     `update_time` TIMESTAMP NULL DEFAULT NULL,
 *     PRIMARY KEY (`id`),
 *     KEY `idx_create_time` (`create_time`),
 *     KEY `idx_app_id` (`app_id`)
 *   ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
 *
 * 回滚 SQL:
 *   DROP TABLE `admin_notifications`;
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('app_id', 100)->nullable()->comment('来源应用标识，NULL=系统通知');
            $table->string('level', 20)->default('info')->comment('级别：info/success/warning/error');
            $table->string('title', 100)->comment('标题');
            $table->string('content', 500)->nullable()->comment('摘要内容');
            $table->string('link', 255)->nullable()->comment('跳转相对路径');
            $table->string('permission_code', 100)->nullable()->comment('权限码，NULL=全员可见');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
            $table->index('create_time', 'idx_create_time');
            $table->index('app_id', 'idx_app_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notifications');
    }
};
