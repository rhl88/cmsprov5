<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_ip_blacklist')) {
            return;
        }

        Schema::create('app_unilogin_ip_blacklist', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('ip_address', 100)->unique()->comment('IP地址或CIDR网段');
            $table->string('reason', 255)->nullable()->comment('封禁原因');
            $table->string('added_by', 50)->nullable()->comment('添加者');
            $table->tinyInteger('auto_blocked')->default(0)->comment('是否自动封禁：0-手动 1-自动');
            $table->timestamp('expires_at')->nullable()->comment('封禁过期时间，NULL表示永久');
            $table->tinyInteger('is_cidr')->default(0)->comment('是否CIDR格式：0-否 1-是');
            $table->tinyInteger('status')->default(1)->comment('状态：0-已解封 1-封禁中');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('expires_at', 'idx_ip_blacklist_expires');
        });

        DB::statement("ALTER TABLE `app_unilogin_ip_blacklist` COMMENT '统一登录-IP黑名单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_ip_blacklist');
    }
};
