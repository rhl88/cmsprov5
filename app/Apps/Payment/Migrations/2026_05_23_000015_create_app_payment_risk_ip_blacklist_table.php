<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_risk_ip_blacklist')) {
            return;
        }

        Schema::create('app_payment_risk_ip_blacklist', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('ip', 45)->index('idx_risk_ip')->comment('IP地址');
            $table->unsignedTinyInteger('type')->default(1)->comment('类型：0-手动添加 1-自动封禁');
            $table->string('reason', 255)->nullable()->comment('封禁原因');
            $table->timestamp('expired_at')->nullable()->comment('封禁过期时间，NULL表示永久');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_risk_ip_blacklist` COMMENT '支付-风控IP黑名单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_risk_ip_blacklist');
    }
};
