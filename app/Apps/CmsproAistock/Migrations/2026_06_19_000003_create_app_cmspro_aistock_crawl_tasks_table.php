<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 采集任务日志表 - 记录每次采集任务的执行情况
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_crawl_tasks')) {
            return;
        }

        Schema::create('app_cmspro_aistock_crawl_tasks', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('platform_id')->default(0)->comment('关联平台ID');
            $table->string('platform_name', 50)->default('')->comment('平台名称（冗余，方便查询）');
            $table->string('keyword', 100)->default('')->comment('采集关键词');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待执行 1-执行中 2-成功 3-失败');
            $table->string('request_url', 500)->default('')->comment('实际请求URL');
            $table->integer('response_code')->default(0)->comment('HTTP响应码');
            $table->integer('data_count')->default(0)->comment('采集到的数据条数');
            $table->text('error_message')->nullable()->comment('错误信息');
            $table->timestamp('started_at')->nullable()->comment('开始时间');
            $table->timestamp('finished_at')->nullable()->comment('结束时间');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index(['platform_id', 'status'], 'idx_platform_status');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_crawl_tasks` COMMENT 'AI选股-采集任务日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_crawl_tasks');
    }
};
