<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_onlinepay_refunds')) {
            return;
        }

        Schema::create('app_onlinepay_refunds', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('refund_no', 64)->unique()->comment('系统退款号');
            $table->string('out_refund_no', 128)->nullable()->index()->comment('商户退款号');
            $table->unsignedBigInteger('order_id')->index()->comment('原订单ID');
            $table->string('channel', 20)->comment('支付渠道');
            $table->decimal('refund_amount', 12, 2)->comment('退款金额');
            $table->decimal('total_amount', 12, 2)->comment('原订单总金额');
            $table->string('reason', 500)->nullable()->comment('退款原因');
            $table->string('channel_refund_no', 128)->nullable()->comment('渠道侧退款号');
            $table->string('channel_error_code', 50)->nullable()->comment('渠道错误码');
            $table->string('channel_error_msg', 255)->nullable()->comment('渠道错误消息');
            $table->timestamp('refunded_at')->nullable()->comment('退款完成时间');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待处理 1-退款中 2-已退款 3-退款失败');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['order_id', 'status'], 'idx_refund_order_status');
        });

        DB::statement("ALTER TABLE `app_onlinepay_refunds` COMMENT '在线支付-退款表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_onlinepay_refunds');
    }
};
