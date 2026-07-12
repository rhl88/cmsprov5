<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payclient_refunds')) {
            return;
        }

        Schema::create('app_payclient_refunds', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('out_refund_no', 64)->unique()->comment('商户退款号');
            $table->string('refund_no', 64)->nullable()->comment('服务端退款号');
            $table->string('out_trade_no', 64)->index()->comment('关联商户订单号');
            $table->decimal('refund_amount', 10, 2)->comment('退款金额');
            $table->decimal('total_amount', 10, 2)->comment('原订单金额');
            $table->string('reason', 200)->nullable()->comment('退款原因');
            $table->unsignedTinyInteger('status')->default(0)->index()->comment('状态：0-退款中 1-退款成功 2-退款失败');
            $table->timestamp('refunded_at')->nullable()->comment('退款完成时间');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_payclient_refunds` COMMENT '支付客户端-退款表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payclient_refunds');
    }
};
