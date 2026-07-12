<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payclient_orders')) {
            return;
        }

        Schema::create('app_payclient_orders', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('out_trade_no', 64)->unique()->comment('商户订单号');
            $table->string('order_no', 64)->nullable()->comment('服务端订单号');
            $table->decimal('amount', 10, 2)->comment('订单金额');
            $table->decimal('real_amount', 10, 2)->nullable()->comment('实付金额');
            $table->string('pay_method', 50)->comment('支付方式');
            $table->string('subject', 200)->nullable()->comment('订单标题');
            $table->text('body')->nullable()->comment('订单描述');
            $table->unsignedTinyInteger('status')->default(0)->index()->comment('状态：0-待支付 1-已支付 2-已关闭 3-全额退款 4-部分退款');
            $table->string('pay_url', 500)->nullable()->comment('支付链接');
            $table->timestamp('paid_at')->nullable()->comment('支付时间');
            $table->unsignedBigInteger('user_id')->nullable()->index()->comment('关联用户ID');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_payclient_orders` COMMENT '支付客户端-订单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payclient_orders');
    }
};
