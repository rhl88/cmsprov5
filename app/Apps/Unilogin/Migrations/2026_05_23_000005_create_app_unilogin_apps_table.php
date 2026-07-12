<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_apps')) {
            return;
        }

        Schema::create('app_unilogin_apps', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('app_code', 50)->unique()->comment('应用编码（唯一标识）');
            $table->string('app_name', 100)->comment('应用名称');
            $table->string('app_secret', 255)->comment('应用密钥');
            $table->tinyInteger('app_type')->default(1)->comment('应用类型：1-Web 2-移动端 3-服务端');
            $table->json('redirect_uris')->comment('允许的回调地址列表（JSON）');
            $table->string('allowed_grants', 100)->default('authorization_code')->comment('允许的授权方式');
            $table->string('scope', 255)->nullable()->comment('授权范围');
            $table->integer('access_token_ttl')->default(7200)->comment('AccessToken有效期（秒）');
            $table->integer('refresh_token_ttl')->default(2592000)->comment('RefreshToken有效期（秒）');
            $table->string('logo', 255)->nullable()->comment('应用Logo URL');
            $table->text('description')->nullable()->comment('应用描述');
            $table->string('front_channel_logout_uri', 500)->nullable()->comment('前端登出URI');
            $table->string('webhook_url', 500)->nullable()->comment('Webhook通知地址');
            $table->string('webhook_secret', 255)->nullable()->comment('Webhook签名密钥');
            $table->tinyInteger('status')->default(1)->comment('状态：0-待审核 1-已启用 2-已禁用 3-已驳回');
            $table->string('reject_reason', 255)->nullable()->comment('驳回原因');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_unilogin_apps` COMMENT '统一登录-接入应用表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_apps');
    }
};
