<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_notification_configs')) {
            return;
        }

        Schema::create('app_unilogin_notification_configs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('type', 20)->unique()->comment('通知类型（唯一标识，如email/sms）');
            $table->json('config')->comment('通知渠道配置（JSON，含SMTP/SMS网关等）');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_unilogin_notification_configs` COMMENT '统一登录-通知配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_notification_configs');
    }
};
