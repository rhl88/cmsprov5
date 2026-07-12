<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_ip_whitelist')) {
            return;
        }

        Schema::create('app_unilogin_ip_whitelist', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('ip_address', 100)->unique()->comment('IP地址或CIDR网段');
            $table->string('reason', 255)->nullable()->comment('加白原因');
            $table->string('added_by', 50)->nullable()->comment('添加者');
            $table->tinyInteger('is_cidr')->default(0)->comment('是否CIDR格式：0-否 1-是');
            $table->tinyInteger('status')->default(1)->comment('状态：0-已移除 1-生效中');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_unilogin_ip_whitelist` COMMENT '统一登录-IP白名单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_ip_whitelist');
    }
};
