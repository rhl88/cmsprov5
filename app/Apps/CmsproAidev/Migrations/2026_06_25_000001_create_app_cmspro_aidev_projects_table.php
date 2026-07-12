<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aidev_projects')) {
            return;
        }

        Schema::create('app_cmspro_aidev_projects', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('项目名称');
            $table->string('app_id', 64)->comment('目标应用ID');
            $table->string('description', 500)->nullable()->comment('项目描述');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-进行中 1-已完成 2-已归档');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('app_id', 'idx_app_id');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_aidev_projects` COMMENT 'AI开发项目表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aidev_projects');
    }
};
