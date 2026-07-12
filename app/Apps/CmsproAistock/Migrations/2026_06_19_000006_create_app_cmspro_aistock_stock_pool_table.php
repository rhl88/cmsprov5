<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 个股池表 - 存储AI筛选和手动添加的个股
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aistock_stock_pool')) {
            return;
        }

        Schema::create('app_cmspro_aistock_stock_pool', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('stock_code', 10)->comment('股票代码，如"000001"');
            $table->string('stock_name', 50)->default('')->comment('股票名称，如"平安银行"');
            $table->string('concept', 100)->default('')->comment('所属概念方向');
            $table->integer('heat_score')->default(0)->comment('热度评分');
            $table->string('source', 50)->default('ai')->comment('入选来源：ai-自动筛选 manual-手动添加');
            $table->text('ai_reason')->nullable()->comment('AI推荐理由');
            $table->unsignedTinyInteger('is_monitoring')->default(1)->comment('是否监控异动：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-移出 1-在池');
            $table->date('in_pool_date')->comment('入池日期');
            $table->date('out_pool_date')->nullable()->comment('出池日期');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('stock_code', 'idx_stock_code');
            $table->index('status', 'idx_status');
            $table->index('concept', 'idx_concept');
        });

        DB::statement("ALTER TABLE `app_cmspro_aistock_stock_pool` COMMENT 'AI选股-个股池表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aistock_stock_pool');
    }
};
