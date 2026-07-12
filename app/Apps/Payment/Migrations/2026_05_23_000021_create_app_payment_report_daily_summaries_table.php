<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_report_daily_summaries')) {
            return;
        }

        Schema::create('app_payment_report_daily_summaries', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->index('idx_daily_summary_project')->comment('项目ID，关联app_payment_projects表');
            $table->unsignedBigInteger('channel_id')->index('idx_daily_summary_channel')->comment('渠道ID，关联app_payment_channels表');
            $table->date('summary_date')->index('idx_daily_summary_date')->comment('汇总日期');
            $table->integer('total_orders')->default(0)->comment('总订单数');
            $table->integer('success_orders')->default(0)->comment('成功订单数');
            $table->decimal('total_amount', 12, 2)->default(0)->comment('总交易金额');
            $table->decimal('success_amount', 12, 2)->default(0)->comment('成功交易金额');
            $table->decimal('refund_amount', 12, 2)->default(0)->comment('退款金额');
            $table->decimal('fee_amount', 12, 2)->default(0)->comment('手续费总额');
            $table->decimal('net_amount', 12, 2)->default(0)->comment('净收入金额');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique(['project_id', 'channel_id', 'summary_date'], 'uk_daily_summary_project_channel_date');
        });
        DB::statement("ALTER TABLE `app_payment_report_daily_summaries` COMMENT '支付-日报汇总表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_report_daily_summaries');
    }
};
