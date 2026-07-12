<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_orders')) {
            return;
        }

        Schema::create('app_payment_orders', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('order_no', 64)->unique()->comment('系统订单号（唯一标识）');
            $table->string('out_trade_no', 128)->index('idx_order_out_trade_no')->comment('商户订单号');
            $table->unsignedBigInteger('project_id')->index('idx_order_project')->comment('项目ID，关联app_payment_projects表');
            $table->unsignedBigInteger('channel_id')->index('idx_order_channel')->comment('渠道ID，关联app_payment_channels表');
            $table->unsignedBigInteger('project_channel_id')->nullable()->comment('项目渠道ID，关联app_payment_project_channels表');
            $table->string('channel_order_no', 128)->nullable()->index('idx_order_channel_order_no')->comment('渠道侧订单号');
            $table->string('pay_method', 30)->comment('支付方式：qrcode/h5/jsapi/app');
            $table->string('subject', 255)->comment('订单标题');
            $table->text('body')->nullable()->comment('订单描述');
            $table->decimal('amount', 12, 2)->comment('订单金额');
            $table->decimal('real_amount', 12, 2)->nullable()->comment('实付金额');
            $table->decimal('fee_amount', 12, 2)->default(0)->comment('手续费');
            $table->string('client_ip', 45)->nullable()->comment('客户端IP地址');
            $table->string('notify_url', 500)->nullable()->comment('异步通知地址');
            $table->string('callback_url', 500)->nullable()->comment('同步回调地址');
            $table->string('pay_url', 500)->nullable()->comment('支付页面URL');
            $table->timestamp('paid_at')->nullable()->comment('支付完成时间');
            $table->timestamp('expired_at')->nullable()->comment('订单过期时间');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待支付 1-已支付 2-已关闭 3-已退款 4-支付失败');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index(['project_id', 'status'], 'idx_order_project_status');
            $table->index(['project_id', 'create_time'], 'idx_order_project_create_time');
            $table->index(['out_trade_no', 'project_id'], 'idx_order_out_trade_project');
        });
        DB::statement("ALTER TABLE `app_payment_orders` COMMENT '支付-订单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_orders');
    }
};
