<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_diandian_users')) {
            return;
        }

        Schema::create('app_cmspro_diandian_users', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->string('username', 50)->unique('username')->comment('用户名');
            $table->string('password', 255)->comment('密码（bcrypt加密）');
            $table->string('phone', 20)->nullable()->comment('手机号');
            $table->string('api_token', 80)->unique('api_token')->nullable()->comment('API认证Token');
            $table->timestamp('last_login_time')->nullable()->comment('最后登录时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('username', 'idx_username');
            $table->index('api_token', 'idx_api_token');
            $table->index('phone', 'idx_phone');
        });

        DB::statement("ALTER TABLE `app_cmspro_diandian_users` COMMENT '点点星球-游戏用户表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_diandian_users');
    }
};
