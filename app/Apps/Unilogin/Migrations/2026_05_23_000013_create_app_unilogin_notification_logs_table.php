<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_notification_logs')) {
            return;
        }

        Schema::create('app_unilogin_notification_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('type', 20)->comment('通知类型：email/sms');
            $table->string('recipient', 255)->comment('接收人（邮箱或手机号）');
            $table->string('subject', 255)->nullable()->comment('通知主题');
            $table->text('content')->nullable()->comment('通知内容');
            $table->string('template_code', 50)->nullable()->comment('使用的模板编码');
            $table->string('status', 20)->default('pending')->comment('发送状态：pending/sent/failed');
            $table->integer('retry_count')->default(0)->comment('已重试次数');
            $table->integer('max_retries')->default(3)->comment('最大重试次数');
            $table->text('error')->nullable()->comment('错误信息');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('type', 'idx_notif_log_type');
            $table->index('status', 'idx_notif_log_status');
            $table->index('create_time', 'idx_notif_log_time');
        });

        DB::statement("ALTER TABLE `app_unilogin_notification_logs` COMMENT '统一登录-通知日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_notification_logs');
    }
};
