<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 采集任务日志表 - 增加请求和响应详情字段
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_aistock_crawl_tasks', function (Blueprint $table) {
            $table->text('request_headers')->nullable()->comment('请求头JSON')->after('request_url');
            $table->text('request_params')->nullable()->comment('请求参数JSON')->after('request_headers');
            $table->longText('response_body')->nullable()->comment('响应体内容')->after('response_code');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_aistock_crawl_tasks', function (Blueprint $table) {
            $table->dropColumn(['request_headers', 'request_params', 'response_body']);
        });
    }
};
