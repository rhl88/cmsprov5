<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_onlinepay_daily_stats')) {
            return;
        }

        Schema::create('app_onlinepay_daily_stats', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->date('stat_date')->comment('统计日期');
            $table->string('channel', 20)->comment('支付渠道');
            $table->integer('total_orders')->default(0)->comment('总订单数');
            $table->integer('paid_orders')->default(0)->comment('成功订单数');
            $table->decimal('total_amount', 14, 2)->default(0)->comment('总金额');
            $table->decimal('paid_amount', 14, 2)->default(0)->comment('成功金额');
            $table->decimal('refund_amount', 12, 2)->default(0)->comment('退款金额');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['stat_date', 'channel'], 'uk_date_channel');
        });

        DB::statement("ALTER TABLE `app_onlinepay_daily_stats` COMMENT '在线支付-日统计表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_onlinepay_daily_stats');
    }
};
