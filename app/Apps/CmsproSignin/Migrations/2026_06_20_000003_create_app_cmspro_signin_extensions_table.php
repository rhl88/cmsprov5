<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_signin_extensions')) {
            return;
        }

        Schema::create('app_cmspro_signin_extensions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 50)->comment('拓展标识，如 treasure_box');
            $table->string('name', 100)->comment('拓展名称，如 随机宝箱');
            $table->string('description', 255)->nullable()->comment('拓展描述');
            $table->string('type', 20)->default('builtin')->comment('拓展类型：builtin-内置');
            $table->json('config')->nullable()->comment('拓展全局配置（JSON）');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('code', 'uk_code');
        });

        DB::statement("ALTER TABLE `app_cmspro_signin_extensions` COMMENT '签到拓展注册表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_signin_extensions');
    }
};
