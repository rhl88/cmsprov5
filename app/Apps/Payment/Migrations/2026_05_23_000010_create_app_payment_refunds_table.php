<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_refunds')) {
            return;
        }

        Schema::create('app_payment_refunds', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('refund_no', 64)->unique()->comment('系统退款号（唯一标识）');
            $table->string('out_refund_no', 128)->nullable()->index('idx_refund_out_refund_no')->comment('商户退款号');
            $table->unsignedBigInteger('order_id')->index('idx_refund_order')->comment('原订单ID，关联app_payment_orders表');
            $table->unsignedBigInteger('project_id')->index('idx_refund_project')->comment('项目ID，关联app_payment_projects表');
            $table->unsignedBigInteger('channel_id')->index('idx_refund_channel')->comment('渠道ID，关联app_payment_channels表');
            $table->decimal('refund_amount', 12, 2)->comment('退款金额');
            $table->decimal('total_amount', 12, 2)->comment('原订单总金额');
            $table->string('reason', 500)->nullable()->comment('退款原因');
            $table->string('channel_refund_no', 128)->nullable()->comment('渠道侧退款号');
            $table->timestamp('refunded_at')->nullable()->comment('退款完成时间');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待处理 1-退款中 2-已退款 3-退款失败 4-已驳回');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index(['order_id', 'status'], 'idx_refund_order_status');
            $table->index(['project_id', 'create_time'], 'idx_refund_project_create_time');
        });
        DB::statement("ALTER TABLE `app_payment_refunds` COMMENT '支付-退款表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_refunds');
    }
};
