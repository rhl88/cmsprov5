<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 采集关键词表 - 管理需要采集的关键词
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_keywords')) {
            return;
        }

        Schema::create('app_cmspro_aistock_keywords', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('keyword', 100)->comment('关键词，如"新能源汽车"、"芯片"');
            $table->string('category', 50)->default('')->comment('关键词分类，如"行业"、"概念"、"公司"');
            $table->string('platform_ids', 255)->default('')->comment('关联平台ID，逗号分隔，如"1,2,3"，空表示所有平台');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('category', 'idx_category');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_keywords` COMMENT 'AI选股-采集关键词表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_keywords');
    }
};
