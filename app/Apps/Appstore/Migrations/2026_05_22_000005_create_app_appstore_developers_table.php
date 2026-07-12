<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_appstore_developers')) {
            return;
        }

        Schema::create('app_appstore_developers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('username', 50)->unique()->comment('开发者用户名');
            $table->string('email', 100)->unique()->comment('开发者邮箱');
            $table->string('password', 255)->comment('密码（bcrypt加密）');
            $table->string('real_name', 50)->nullable()->comment('真实姓名');
            $table->string('phone', 20)->nullable()->comment('手机号码');
            $table->string('company', 100)->nullable()->comment('所属公司');
            $table->string('avatar', 255)->nullable()->comment('头像URL');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->decimal('balance', 12, 2)->default(0.00)->comment('账户余额');
            $table->timestamp('last_login_time')->nullable()->comment('最后登录时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_appstore_developers` COMMENT '应用市场-开发者表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_appstore_developers');
    }
};
