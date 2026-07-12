<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_risk_rules')) {
            return;
        }

        Schema::create('app_payment_risk_rules', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->default(0)->index('idx_risk_rule_project')->comment('项目ID，关联app_payment_projects表');
            $table->string('name', 100)->comment('规则名称');
            $table->string('type', 30)->comment('规则类型：amount_limit/frequency_limit/ip_blacklist/device_blacklist');
            $table->json('config')->comment('规则配置（JSON）');
            $table->string('action', 20)->comment('触发动作：block/captcha/review');
            $table->integer('priority')->default(0)->comment('优先级，数值越大越优先');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_risk_rules` COMMENT '支付-风控规则表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_risk_rules');
    }
};
