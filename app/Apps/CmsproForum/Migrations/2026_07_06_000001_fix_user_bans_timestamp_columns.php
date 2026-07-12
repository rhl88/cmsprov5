<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 修复 app_cmspro_forum_user_bans 表时间字段不一致
 *
 * 版本号: V2026070601
 * 变更类型: DDL - 字段重命名
 * 影响表: app_cmspro_forum_user_bans
 * 风险等级: 低（仅重命名，保留数据）
 *
 * 背景：原迁移 2026_06_10_000002 使用 $table->timestamps() 创建 created_at/updated_at 列，
 * 但 UserBan 模型声明 CREATED_AT='create_time' / UPDATED_AT='update_time'，
 * 导致 Eloquent 写入时字段不匹配，禁言功能抛出 Column not found 异常。
 *
 * 本迁移将 created_at 重命名为 create_time，updated_at 重命名为 update_time，
 * 与模型常量对齐，保留现有数据。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_forum_user_bans')) {
            return;
        }

        // 幂等性：仅在 create_time 不存在且 created_at 存在时执行
        if (!Schema::hasColumn('app_cmspro_forum_user_bans', 'create_time')
            && Schema::hasColumn('app_cmspro_forum_user_bans', 'created_at')) {
            Schema::table('app_cmspro_forum_user_bans', function (Blueprint $table) {
                $table->renameColumn('created_at', 'create_time');
            });
        }

        // 幂等性：仅在 update_time 不存在且 updated_at 存在时执行
        if (!Schema::hasColumn('app_cmspro_forum_user_bans', 'update_time')
            && Schema::hasColumn('app_cmspro_forum_user_bans', 'updated_at')) {
            Schema::table('app_cmspro_forum_user_bans', function (Blueprint $table) {
                $table->renameColumn('updated_at', 'update_time');
            });
        }
    }

    /**
     * 回滚方案：将 create_time/update_time 恢复为 created_at/updated_at
     */
    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_forum_user_bans')) {
            return;
        }

        if (Schema::hasColumn('app_cmspro_forum_user_bans', 'create_time')
            && !Schema::hasColumn('app_cmspro_forum_user_bans', 'created_at')) {
            Schema::table('app_cmspro_forum_user_bans', function (Blueprint $table) {
                $table->renameColumn('create_time', 'created_at');
            });
        }

        if (Schema::hasColumn('app_cmspro_forum_user_bans', 'update_time')
            && !Schema::hasColumn('app_cmspro_forum_user_bans', 'updated_at')) {
            Schema::table('app_cmspro_forum_user_bans', function (Blueprint $table) {
                $table->renameColumn('update_time', 'updated_at');
            });
        }
    }
};
