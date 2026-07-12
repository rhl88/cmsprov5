<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 热点排名表 - 存储AI分析生成的热点排名
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_hot_topics')) {
            return;
        }

        Schema::create('app_cmspro_aistock_hot_topics', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('title', 200)->comment('热点标题');
            $table->string('concept', 100)->default('')->comment('概念方向，如"新能源"、"AI芯片"');
            $table->integer('heat_score')->default(0)->comment('热度评分（AI计算，0-100）');
            $table->string('stock_codes', 1000)->default('')->comment('关联个股代码，逗号分隔，如"000001,600519"');
            $table->integer('source_count')->default(0)->comment('数据来源条数');
            $table->text('analysis_result')->nullable()->comment('AI分析结果摘要');
            $table->date('analysis_date')->comment('分析日期');
            $table->integer('rank')->default(0)->comment('排名序号');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-隐藏 1-显示');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('analysis_date', 'idx_analysis_date');
            $table->index('heat_score', 'idx_heat_score');
            $table->index('concept', 'idx_concept');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_hot_topics` COMMENT 'AI选股-热点排名表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_hot_topics');
    }
};
