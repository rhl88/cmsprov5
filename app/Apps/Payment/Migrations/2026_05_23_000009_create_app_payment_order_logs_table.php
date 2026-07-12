<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_order_logs')) {
            return;
        }

        Schema::create('app_payment_order_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('order_id')->index('idx_order_log_order')->comment('订单ID，关联app_payment_orders表');
            $table->unsignedTinyInteger('from_status')->comment('变更前状态');
            $table->unsignedTinyInteger('to_status')->comment('变更后状态');
            $table->string('action', 50)->comment('触发动作');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
        });
        DB::statement("ALTER TABLE `app_payment_order_logs` COMMENT '支付-订单状态变更日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_order_logs');
    }
};
