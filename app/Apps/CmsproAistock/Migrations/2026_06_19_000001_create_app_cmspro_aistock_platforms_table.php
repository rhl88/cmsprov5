<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 采集平台表 - 用户可自定义采集平台，支持启用/禁用和频率配置
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_platforms')) {
            return;
        }

        Schema::create('app_cmspro_aistock_platforms', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('平台名称，如"东方财富"、"微信公众号"、"抖音"');
            $table->string('code', 50)->comment('平台编码，如"eastmoney"、"wechat"、"douyin"');
            $table->unsignedTinyInteger('type')->default(1)->comment('平台类型：1-财经API 2-社交媒体 3-新闻资讯 4-其他');
            $table->string('api_url', 500)->nullable()->comment('API地址或采集入口URL');
            $table->string('api_method', 10)->default('GET')->comment('请求方法：GET/POST');
            $table->text('api_headers')->nullable()->comment('请求头JSON，如 {"Authorization": "Bearer xxx"}');
            $table->text('api_params')->nullable()->comment('请求参数JSON模板');
            $table->text('parse_rule')->nullable()->comment('数据解析规则JSON，定义如何提取关键字段');
            $table->integer('crawl_interval')->default(30)->comment('采集频率（分钟），如30表示每30分钟采集一次');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('last_crawled_at')->nullable()->comment('最后采集时间');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('code', 'idx_code');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_platforms` COMMENT 'AI选股-采集平台表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_platforms');
    }
};
