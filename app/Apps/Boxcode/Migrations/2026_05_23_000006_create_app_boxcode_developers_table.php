<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_developers')) {
            return;
        }

        Schema::create('app_boxcode_developers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('开发者名称');
            $table->string('slug', 100)->unique()->comment('URL友好标识（唯一）');
            $table->string('avatar', 255)->nullable()->comment('头像URL');
            $table->text('bio')->nullable()->comment('简介');
            $table->string('type', 20)->default('individual')->comment('类型：individual-个人 organization-组织');
            $table->string('website', 255)->nullable()->comment('官方网站');
            $table->string('status', 20)->default('pending')->comment('状态：active/inactive/banned');
            $table->unsignedBigInteger('user_id')->nullable()->unique()->comment('关联系统用户ID（唯一）');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->index('user_id', 'idx_developer_user');
            $table->index('status', 'idx_developer_status');
        });
        DB::statement("ALTER TABLE `app_boxcode_developers` COMMENT '软件仓库-开发者表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_developers');
    }
};
