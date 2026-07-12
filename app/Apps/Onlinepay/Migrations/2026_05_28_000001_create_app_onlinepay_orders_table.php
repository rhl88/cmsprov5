<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_onlinepay_orders')) {
            return;
        }

        Schema::create('app_onlinepay_orders', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('order_no', 64)->unique()->comment('系统订单号');
            $table->string('out_trade_no', 128)->index()->comment('商户订单号');
            $table->string('channel', 20)->comment('支付渠道：wechat/alipay/qqpay/unionpay');
            $table->string('pay_method', 30)->comment('支付方式：native/h5/jsapi/app/page/wap/facetoface');
            $table->string('subject', 255)->comment('订单标题');
            $table->text('body')->nullable()->comment('订单描述');
            $table->decimal('amount', 12, 2)->comment('订单金额');
            $table->decimal('real_amount', 12, 2)->nullable()->comment('实付金额');
            $table->string('currency', 10)->default('CNY')->comment('币种');
            $table->string('channel_order_no', 128)->nullable()->index()->comment('渠道侧订单号');
            $table->text('pay_url')->nullable()->comment('支付链接/二维码内容');
            $table->string('client_ip', 45)->nullable()->comment('客户端IP');
            $table->string('notify_url', 500)->nullable()->comment('异步通知地址');
            $table->string('callback_url', 500)->nullable()->comment('同步回调地址');
            $table->timestamp('paid_at')->nullable()->comment('支付完成时间');
            $table->timestamp('expired_at')->nullable()->comment('过期时间');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待支付 1-已支付 2-已关闭 3-已退款 4-部分退款');
            $table->unsignedBigInteger('user_id')->nullable()->index()->comment('关联用户ID');
            $table->string('user_type', 50)->nullable()->comment('用户类型：admin/user');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['channel', 'status'], 'idx_channel_status');
            $table->index(['user_id', 'user_type'], 'idx_user');
            $table->index('create_time');
        });

        DB::statement("ALTER TABLE `app_onlinepay_orders` COMMENT '在线支付-订单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_onlinepay_orders');
    }
};
