<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_taskmgr_logs')) {
            return;
        }

        Schema::create('app_cmspro_taskmgr_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('task_id')->comment('任务ID，关联app_cmspro_taskmgr_tasks表');
            $table->unsignedTinyInteger('status')->default(0)->comment('执行状态：0-失败 1-成功');
            $table->text('output')->nullable()->comment('执行输出');
            $table->text('error')->nullable()->comment('错误信息');
            $table->timestamp('start_at')->nullable()->comment('开始时间');
            $table->timestamp('end_at')->nullable()->comment('结束时间');
            $table->unsignedInteger('duration')->nullable()->comment('执行耗时（毫秒）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('task_id');
            $table->index('status');
            $table->index('create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_taskmgr_logs` COMMENT '任务执行日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_taskmgr_logs');
    }
};
