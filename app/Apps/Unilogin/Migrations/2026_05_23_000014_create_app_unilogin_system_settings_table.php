<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_unilogin_system_settings')) {
            return;
        }

        Schema::create('app_unilogin_system_settings', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('key', 100)->unique()->comment('设置键（唯一标识）');
            $table->text('value')->comment('设置值');
            $table->string('category', 30)->default('general')->comment('设置分类');
            $table->timestamp('create_time')->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('category', 'idx_setting_category');
        });

        DB::statement("ALTER TABLE `app_unilogin_system_settings` COMMENT '统一登录-系统设置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_unilogin_system_settings');
    }
};
