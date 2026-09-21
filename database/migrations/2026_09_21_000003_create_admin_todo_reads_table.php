<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 创建后台待办已读记录表（聚合型待办的「点击已读」持久化）。
 *
 * 聚合待办（HookManager Filter 'admin.notifications.todos'）为各应用实时统计，
 * 无持久化记录；本表按「管理员 + 待办 key」记录其点击时已见的数量 seen_count，
 * 徽标仅对「当前数量 - 已见数量」的增量提醒：点击后不再提醒，业务量减少自动
 * 收敛，之后新增的数量恢复提醒。
 *
 * 等价 MySQL SQL（升级）:
 *   CREATE TABLE `admin_todo_reads` (
 *     `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 *     `user_id` BIGINT UNSIGNED NOT NULL COMMENT '管理员ID',
 *     `todo_key` VARCHAR(150) NOT NULL COMMENT '待办条目key（{appId}.{业务}）',
 *     `seen_count` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '点击时已见的待办数量',
 *     `create_time` TIMESTAMP NULL DEFAULT NULL,
 *     `update_time` TIMESTAMP NULL DEFAULT NULL,
 *     PRIMARY KEY (`id`),
 *     UNIQUE KEY `uk_admin_todo_reads_user_key` (`user_id`, `todo_key`)
 *   ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
 *
 * 回滚 SQL:
 *   DROP TABLE `admin_todo_reads`;
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_todo_reads', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('管理员ID');
            $table->string('todo_key', 150)->comment('待办条目key（{appId}.{业务}）');
            $table->unsignedInteger('seen_count')->default(0)->comment('点击时已见的待办数量');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
            $table->unique(['user_id', 'todo_key'], 'uk_admin_todo_reads_user_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_todo_reads');
    }
};
