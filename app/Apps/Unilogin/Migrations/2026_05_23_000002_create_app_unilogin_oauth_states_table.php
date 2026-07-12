<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_oauth_states')) {
            return;
        }

        Schema::create('app_unilogin_oauth_states', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('state', 64)->unique()->comment('OAuth2 state参数（防CSRF）');
            $table->bigInteger('user_id')->nullable()->comment('关联用户ID');
            $table->string('channel_code', 50)->comment('渠道编码');
            $table->string('redirect_uri', 500)->nullable()->comment('回调地址');
            $table->string('mode', 20)->default('login')->comment('模式：login-登录 bind-绑定');
            $table->timestamp('expires_at')->comment('过期时间');
            $table->tinyInteger('used')->default(0)->comment('是否已使用：0-未使用 1-已使用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');

            $table->index('expires_at', 'idx_oauth_state_expires');
        });

        DB::statement("ALTER TABLE `app_unilogin_oauth_states` COMMENT '统一登录-OAuth状态表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_oauth_states');
    }
};
