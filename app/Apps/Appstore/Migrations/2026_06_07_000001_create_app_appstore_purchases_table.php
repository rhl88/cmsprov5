<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_appstore_purchases')) {
            return;
        }

        Schema::create('app_appstore_purchases', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('admin_id')->comment('购买管理员ID');
            $table->string('app_id', 64)->comment('应用标识');
            $table->string('app_version', 32)->nullable()->comment('购买时版本');
            $table->decimal('price', 10, 2)->default(0.00)->comment('购买价格');
            $table->string('pay_order_no', 64)->nullable()->comment('Onlinepay系统订单号');
            $table->string('out_trade_no', 128)->comment('商户订单号（幂等键）');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待支付 1-已购买 2-已关闭');
            $table->timestamp('paid_at')->nullable()->comment('支付完成时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['admin_id', 'app_id'], 'uk_admin_app');
            $table->index('pay_order_no', 'idx_pay_order_no');
            $table->index('out_trade_no', 'idx_out_trade_no');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_appstore_purchases` COMMENT '应用市场-购买记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_appstore_purchases');
    }
};
