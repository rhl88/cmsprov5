<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_risk_rules')) {
            return;
        }

        Schema::create('app_unilogin_risk_rules', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('rule_code', 50)->unique()->comment('规则编码（唯一标识）');
            $table->string('rule_name', 100)->comment('规则名称');
            $table->string('rule_type', 30)->comment('规则类型：ip_frequency/device_frequency/region_abnormal');
            $table->json('conditions')->comment('触发条件（JSON）');
            $table->string('action', 30)->comment('触发动作：block/captcha/verify');
            $table->integer('priority')->default(0)->comment('优先级，数值越大越优先');
            $table->tinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_unilogin_risk_rules` COMMENT '统一登录-风控规则表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_risk_rules');
    }
};
