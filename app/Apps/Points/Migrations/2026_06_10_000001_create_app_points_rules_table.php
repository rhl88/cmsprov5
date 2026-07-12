<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_points_rules')) {
            return;
        }

        Schema::create('app_points_rules', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('规则名称，如：发帖奖励');
            $table->string('event', 50)->unique()->comment('事件代码，如：topic.create');
            $table->unsignedBigInteger('points_type_id')->comment('积分类型ID，关联app_points_types表');
            $table->bigInteger('amount')->default(0)->comment('积分变动值，正数增加负数扣减');
            $table->integer('daily_limit')->default(0)->comment('每日上限次数，0=不限');
            $table->integer('interval_seconds')->default(0)->comment('触发间隔（秒），0=不限');
            $table->string('description', 200)->nullable()->comment('规则描述');
            $table->integer('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('points_type_id', 'idx_points_type_id');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_points_rules` COMMENT '积分规则表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_points_rules');
    }
};
