<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 导航管理应用自定义风格表迁移
 *
 * 幂等性：up() 使用 Schema::hasTable() 检查，down() 使用 Schema::dropIfExists()。
 * 兼容性：comment() 在 MySQL 生效，SQLite 自动忽略。
 */
return new class extends Migration
{
    /**
     * 执行迁移
     */
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_nav_themes')) {
            Schema::create('app_cmspro_nav_themes', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('name', 50)->comment('风格名称');
                $table->string('theme_key', 50)->comment('风格标识，custom_ 前缀 + 随机串，全局唯一');
                $table->string('base_theme', 50)->comment('基础风格标识：default/green/purple/orange/dark');
                $table->text('variables')->nullable()->comment('CSS 变量 JSON，key-value 覆盖值');
                $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-删除 1-正常');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->unique('theme_key', 'uk_nav_themes_key');
                $table->index('status', 'idx_nav_themes_status');
            });

            // 表备注（仅 MySQL 生效，SQLite 忽略）
            $driver = Schema::getConnection()->getDriverName();
            if ($driver !== 'sqlite') {
                DB::statement("ALTER TABLE `app_cmspro_nav_themes` COMMENT '导航自定义风格表'");
            }
        }
    }

    /**
     * 回滚迁移
     */
    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_nav_themes');
    }
};
