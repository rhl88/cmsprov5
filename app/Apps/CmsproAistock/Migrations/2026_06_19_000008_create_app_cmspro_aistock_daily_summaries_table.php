<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 午盘总结表 - 存储每日AI午盘分析和人工编辑内容
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_daily_summaries')) {
            return;
        }

        Schema::create('app_cmspro_aistock_daily_summaries', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->date('summary_date')->comment('总结日期');
            $table->string('market_direction', 50)->default('')->comment('大盘方向，如"震荡上行"、"弱势调整"');
            $table->text('ai_analysis')->nullable()->comment('AI分析内容');
            $table->text('human_comment')->nullable()->comment('人工点评');
            $table->string('hot_concepts', 500)->default('')->comment('当日热门概念，逗号分隔');
            $table->text('risk_warning')->nullable()->comment('风险提示');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-草稿 1-已发布');
            $table->unsignedBigInteger('author_id')->default(0)->comment('编辑人ID');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('summary_date', 'idx_summary_date');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_daily_summaries` COMMENT 'AI选股-午盘总结表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_daily_summaries');
    }
};
