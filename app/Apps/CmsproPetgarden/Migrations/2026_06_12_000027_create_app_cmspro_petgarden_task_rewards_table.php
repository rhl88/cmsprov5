<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_task_rewards')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_task_rewards', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('task_id')->unique()->comment('任务ID');
            $table->unsignedInteger('points')->default(0)->comment('积分');
            $table->unsignedInteger('experience')->default(0)->comment('经验');
            $table->unsignedInteger('happiness')->default(0)->comment('心情');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_task_rewards` COMMENT '任务奖励表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_task_rewards');
    }
};
