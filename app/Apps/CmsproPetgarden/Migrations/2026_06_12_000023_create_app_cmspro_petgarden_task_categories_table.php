<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_task_categories')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_task_categories', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('parent_id')->nullable()->comment('上级分类ID');
            $table->string('name', 50)->comment('分类名称');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_task_categories` COMMENT '任务分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_task_categories');
    }
};
