<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_channels')) {
            return;
        }

        Schema::create('app_unilogin_channels', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('channel_code', 50)->unique()->comment('渠道编码（唯一标识，如github/wechat）');
            $table->string('channel_name', 50)->comment('渠道显示名称');
            $table->string('channel_type', 20)->comment('渠道类型：oauth2/email_code/sms_code');
            $table->string('client_id', 255)->default('')->comment('OAuth2 Client ID');
            $table->text('client_secret')->nullable()->comment('OAuth2 Client Secret');
            $table->string('authorize_url', 500)->nullable()->comment('OAuth2 授权URL');
            $table->string('token_url', 500)->nullable()->comment('OAuth2 Token URL');
            $table->string('userinfo_url', 500)->nullable()->comment('OAuth2 用户信息URL');
            $table->string('scope', 255)->nullable()->comment('OAuth2 授权范围');
            $table->string('redirect_uri', 500)->nullable()->comment('OAuth2 回调地址');
            $table->json('extra_config')->nullable()->comment('额外配置（JSON）');
            $table->string('icon', 50)->nullable()->comment('渠道图标');
            $table->integer('sort_order')->default(0)->comment('排序值，越小越靠前');
            $table->tinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('status', 'idx_channel_status');
        });

        DB::statement("ALTER TABLE `app_unilogin_channels` COMMENT '统一登录-渠道表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_channels');
    }
};
