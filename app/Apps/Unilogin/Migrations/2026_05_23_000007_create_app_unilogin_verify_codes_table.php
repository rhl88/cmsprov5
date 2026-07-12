<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_verify_codes')) {
            return;
        }

        Schema::create('app_unilogin_verify_codes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('target', 100)->comment('验证目标（邮箱或手机号）');
            $table->tinyInteger('code_type')->comment('验证码类型：1-注册 2-登录 3-重置密码 4-绑定手机 5-绑定邮箱');
            $table->string('code', 10)->comment('验证码');
            $table->timestamp('expires_at')->comment('过期时间');
            $table->tinyInteger('used')->default(0)->comment('是否已使用：0-未使用 1-已使用');
            $table->string('ip_address', 45)->nullable()->comment('请求IP地址');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');

            $table->index(['target', 'code_type'], 'idx_verify_target');
            $table->index('expires_at', 'idx_verify_expires');
        });

        DB::statement("ALTER TABLE `app_unilogin_verify_codes` COMMENT '统一登录-验证码表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_verify_codes');
    }
};
