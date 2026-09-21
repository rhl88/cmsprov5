<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建后台通知已读记录表（广播通知按管理员独立已读）。
 *
 * 等价 MySQL SQL（升级）:
 *   CREATE TABLE `admin_notification_reads` (
 *     `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 *     `notification_id` BIGINT UNSIGNED NOT NULL,
 *     `user_id` BIGINT UNSIGNED NOT NULL,
 *     `create_time` TIMESTAMP NULL DEFAULT NULL,
 *     PRIMARY KEY (`id`),
 *     UNIQUE KEY `uk_notification_user` (`notification_id`, `user_id`),
 *     KEY `idx_user_id` (`user_id`)
 *   ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
 *
 * 回滚 SQL:
 *   DROP TABLE `admin_notification_reads`;
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_notification_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('notification_id')->comment('通知ID');
            $table->unsignedBigInteger('user_id')->comment('管理员ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->unique(['notification_id', 'user_id'], 'uk_notification_user');
            $table->index('user_id', 'idx_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notification_reads');
    }
};
