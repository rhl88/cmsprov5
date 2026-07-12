<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_refund_logs')) {
            return;
        }

        Schema::create('app_payment_refund_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('refund_id')->index('idx_refund_log_refund')->comment('退款ID，关联app_payment_refunds表');
            $table->unsignedTinyInteger('from_status')->comment('变更前状态');
            $table->unsignedTinyInteger('to_status')->comment('变更后状态');
            $table->string('action', 50)->comment('触发动作');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
        });
        DB::statement("ALTER TABLE `app_payment_refund_logs` COMMENT '支付-退款状态变更日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_refund_logs');
    }
};
