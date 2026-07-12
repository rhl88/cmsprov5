<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_authorization_codes')) {
            return;
        }

        Schema::create('app_unilogin_authorization_codes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 64)->unique()->comment('授权码');
            $table->bigInteger('user_id')->comment('授权用户ID');
            $table->bigInteger('app_id')->comment('接入应用ID');
            $table->string('redirect_uri', 500)->comment('回调地址');
            $table->string('scope', 255)->nullable()->comment('授权范围');
            $table->string('nonce', 100)->nullable()->comment('Nonce值（防重放）');
            $table->string('code_challenge', 255)->nullable()->comment('PKCE Code Challenge');
            $table->string('code_challenge_method', 10)->nullable()->comment('PKCE方法：S256/plain');
            $table->timestamp('expires_at')->comment('过期时间');
            $table->tinyInteger('used')->default(0)->comment('是否已使用：0-未使用 1-已使用');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');

            $table->index('expires_at', 'idx_auth_code_expires');
        });

        DB::statement("ALTER TABLE `app_unilogin_authorization_codes` COMMENT '统一登录-授权码表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_authorization_codes');
    }
};
