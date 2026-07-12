<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_risk_rule_logs')) {
            return;
        }

        Schema::create('app_payment_risk_rule_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('rule_id')->index('idx_risk_rule_log_rule')->comment('规则ID，关联app_payment_risk_rules表');
            $table->unsignedBigInteger('order_id')->nullable()->comment('订单ID，关联app_payment_orders表');
            $table->string('action', 20)->comment('执行动作：block/captcha/review');
            $table->json('result')->nullable()->comment('执行结果（JSON）');
            $table->string('client_ip', 45)->nullable()->comment('客户端IP地址');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');

            $table->index(['rule_id', 'create_time'], 'idx_risk_rule_log_rule_time');
        });
        DB::statement("ALTER TABLE `app_payment_risk_rule_logs` COMMENT '支付-风控规则命中日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_risk_rule_logs');
    }
};
