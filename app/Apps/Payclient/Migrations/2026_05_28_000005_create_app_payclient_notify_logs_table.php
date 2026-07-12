<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payclient_notify_logs')) {
            return;
        }

        Schema::create('app_payclient_notify_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('type', 20)->index()->comment('通知类型：payment/refund/order_closed');
            $table->string('order_no', 64)->nullable()->comment('服务端订单号');
            $table->string('out_trade_no', 64)->nullable()->index()->comment('商户订单号');
            $table->json('content')->comment('通知内容');
            $table->unsignedTinyInteger('status')->default(0)->index()->comment('处理状态：0-未处理 1-已处理 2-处理失败');
            $table->text('response')->nullable()->comment('处理结果');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_payclient_notify_logs` COMMENT '支付客户端-通知日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payclient_notify_logs');
    }
};
