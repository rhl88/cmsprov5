<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_taskmgr_tasks')) {
            return;
        }

        Schema::create('app_cmspro_taskmgr_tasks', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('任务名称');
            $table->unsignedTinyInteger('type')->default(1)->comment('任务类型：1-Artisan命令 2-Shell命令 3-URL请求');
            $table->string('command', 500)->comment('执行内容，Artisan命令如migrate，Shell命令如ls -la，URL如https://example.com/cron');
            $table->string('cron_expression', 100)->comment('Cron表达式，如*/5 * * * *');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('last_run_at')->nullable()->comment('上次执行时间');
            $table->timestamp('next_run_at')->nullable()->comment('下次执行时间');
            $table->unsignedTinyInteger('without_overlapping')->default(0)->comment('是否禁止重叠执行：0-否 1-是');
            $table->unsignedInteger('timeout')->default(600)->comment('超时时间（秒）');
            $table->string('description', 500)->nullable()->comment('任务描述');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status');
            $table->index('next_run_at');
        });

        DB::statement("ALTER TABLE `app_cmspro_taskmgr_tasks` COMMENT '定时任务表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_taskmgr_tasks');
    }
};
