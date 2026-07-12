<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_payment_risk_device_fingerprints')) {
            return;
        }

        Schema::create('app_payment_risk_device_fingerprints', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('fingerprint', 64)->unique()->comment('设备指纹（唯一标识）');
            $table->integer('risk_score')->default(0)->comment('风险评分（0-100）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-正常 1-可疑 2-封禁');
            $table->timestamp('first_seen_at')->nullable()->comment('首次出现时间');
            $table->timestamp('last_seen_at')->nullable()->comment('最后出现时间');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_payment_risk_device_fingerprints` COMMENT '支付-设备指纹表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_payment_risk_device_fingerprints');
    }
};
