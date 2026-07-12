<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_logs')) {
            return;
        }

        Schema::create('app_cmspro_flow_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('流程ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('执行用户ID');
            $table->unsignedTinyInteger('run_mode')->default(1)->comment('运行模式：1-在线 2-Win 3-Linux');
            $table->unsignedTinyInteger('status')->default(2)->comment('执行状态：0-失败 1-成功 2-执行中');
            $table->longText('output')->nullable()->comment('执行输出');
            $table->text('error')->nullable()->comment('错误信息');
            $table->timestamp('start_at')->nullable()->comment('开始时间');
            $table->timestamp('end_at')->nullable()->comment('结束时间');
            $table->unsignedInteger('duration')->default(0)->comment('耗时（毫秒）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('flow_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_logs` COMMENT '工作流-执行日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_logs');
    }
};
