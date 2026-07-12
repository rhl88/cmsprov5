<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 原始采集数据表 - 存储从各平台采集的原始数据
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_raw_data')) {
            return;
        }

        Schema::create('app_cmspro_aistock_raw_data', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('platform_id')->default(0)->comment('关联平台ID');
            $table->string('platform_name', 50)->default('')->comment('平台名称');
            $table->string('keyword', 100)->default('')->comment('关联关键词');
            $table->string('title', 500)->default('')->comment('数据标题');
            $table->text('content')->nullable()->comment('数据内容');
            $table->string('source_url', 500)->default('')->comment('来源URL');
            $table->timestamp('published_at')->nullable()->comment('发布时间');
            $table->longText('raw_response')->nullable()->comment('原始响应JSON');
            $table->unsignedTinyInteger('is_analyzed')->default(0)->comment('是否已分析：0-未分析 1-已分析');
            $table->unsignedBigInteger('crawl_task_id')->default(0)->comment('关联采集任务ID');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index(['platform_id', 'is_analyzed'], 'idx_platform_analyzed');
            $table->index('keyword', 'idx_keyword');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_raw_data` COMMENT 'AI选股-原始采集数据表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_raw_data');
    }
};
