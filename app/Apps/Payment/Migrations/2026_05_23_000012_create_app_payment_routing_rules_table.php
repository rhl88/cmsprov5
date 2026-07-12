<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_routing_rules')) {
            return;
        }

        Schema::create('app_payment_routing_rules', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->default(0)->index('idx_routing_rule_project')->comment('项目ID，关联app_payment_projects表');
            $table->unsignedBigInteger('channel_id')->index('idx_routing_rule_channel')->comment('渠道ID，关联app_payment_channels表');
            $table->string('name', 100)->comment('规则名称');
            $table->integer('priority')->default(0)->comment('优先级，数值越大越优先');
            $table->integer('weight')->default(1)->comment('权重（用于加权路由）');
            $table->string('pay_method', 30)->nullable()->comment('支付方式');
            $table->decimal('amount_min', 12, 2)->nullable()->comment('最小金额');
            $table->decimal('amount_max', 12, 2)->nullable()->comment('最大金额');
            $table->time('time_start')->nullable()->comment('生效开始时间');
            $table->time('time_end')->nullable()->comment('生效结束时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_routing_rules` COMMENT '支付-路由规则表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_routing_rules');
    }
};
