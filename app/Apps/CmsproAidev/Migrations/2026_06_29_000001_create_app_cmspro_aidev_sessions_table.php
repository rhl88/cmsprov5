<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_aidev_sessions')) {
            return;
        }

        Schema::create('app_cmspro_aidev_sessions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('project_id')->comment('关联项目ID');
            $table->string('title', 200)->default('新会话')->comment('会话标题');
            $table->unsignedBigInteger('parent_id')->nullable()->comment('Fork来源会话ID');
            $table->unsignedBigInteger('model_id')->nullable()->comment('默认模型配置ID');
            $table->unsignedTinyInteger('status')->default(1)->comment('1-活跃 0-归档');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('project_id', 'idx_project_id');
            $table->index('parent_id', 'idx_parent_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_aidev_sessions` COMMENT 'AI开发会话表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aidev_sessions');
    }
};
