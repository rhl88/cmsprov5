<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_user_2fa')) {
            return;
        }

        Schema::create('app_unilogin_user_2fa', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('user_id')->unique()->comment('用户ID（唯一）');
            $table->string('secret', 255)->comment('TOTP密钥');
            $table->tinyInteger('enabled')->default(0)->comment('是否启用：0-未启用 1-已启用');
            $table->json('backup_codes')->nullable()->comment('备用恢复码（JSON数组）');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_unilogin_user_2fa` COMMENT '统一登录-用户双因素认证表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_user_2fa');
    }
};
