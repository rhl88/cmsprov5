<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_login_logs')) {
            return;
        }

        Schema::create('app_unilogin_login_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('user_id')->nullable()->comment('用户ID');
            $table->string('username', 50)->nullable()->comment('登录用户名');
            $table->string('login_type', 20)->comment('登录类型：password/oauth2/verify_code');
            $table->string('channel_code', 50)->nullable()->comment('登录渠道编码');
            $table->string('app_code', 50)->nullable()->comment('接入应用编码');
            $table->string('ip_address', 45)->nullable()->comment('登录IP地址');
            $table->string('location', 100)->nullable()->comment('登录地理位置');
            $table->text('user_agent')->nullable()->comment('浏览器User-Agent');
            $table->string('device_info', 255)->nullable()->comment('设备信息');
            $table->tinyInteger('login_result')->comment('登录结果：0-失败 1-成功');
            $table->string('fail_reason', 255)->nullable()->comment('失败原因');
            $table->tinyInteger('risk_level')->default(0)->comment('风险等级：0-无 1-低 2-中 3-高');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');

            $table->index('user_id', 'idx_login_log_user');
            $table->index('create_time', 'idx_login_log_time');
            $table->index('ip_address', 'idx_login_log_ip');
        });

        DB::statement("ALTER TABLE `app_unilogin_login_logs` COMMENT '统一登录-登录日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_login_logs');
    }
};
