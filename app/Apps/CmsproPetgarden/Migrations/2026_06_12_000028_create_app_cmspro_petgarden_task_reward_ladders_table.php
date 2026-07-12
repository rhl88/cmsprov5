<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_task_reward_ladders')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_task_reward_ladders', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('task_id')->comment('任务ID');
            $table->unsignedInteger('min_time')->comment('最短用时（分钟）');
            $table->unsignedInteger('max_time')->nullable()->comment('最长用时（分钟）');
            $table->unsignedInteger('points')->comment('积分');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('task_id', 'idx_task_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_task_reward_ladders` COMMENT '奖励阶梯表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_task_reward_ladders');
    }
};
