<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_sessions')) {
            return;
        }

        Schema::create('app_unilogin_sessions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('session_id', 64)->unique()->comment('会话唯一标识');
            $table->bigInteger('user_id')->comment('用户ID');
            $table->string('app_id', 50)->nullable()->comment('接入应用ID');
            $table->string('login_type', 20)->comment('登录类型：password/oauth2/verify_code');
            $table->string('login_channel', 50)->nullable()->comment('登录渠道编码');
            $table->string('ip_address', 45)->comment('登录IP地址');
            $table->text('user_agent')->nullable()->comment('浏览器User-Agent');
            $table->string('device_info', 255)->nullable()->comment('设备信息');
            $table->string('location', 100)->nullable()->comment('地理位置');
            $table->timestamp('expired_at')->comment('会话过期时间');
            $table->tinyInteger('status')->default(1)->comment('状态：0-已失效 1-有效');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('user_id', 'idx_session_user');
            $table->index('expired_at', 'idx_session_expires');
        });

        DB::statement("ALTER TABLE `app_unilogin_sessions` COMMENT '统一登录-会话表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_sessions');
    }
};
