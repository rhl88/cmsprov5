<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_badges')) {
            return;
        }

        Schema::create('app_cmspro_forum_badges', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->string('name', 30)->comment('勋章名称');
            $table->string('description', 255)->nullable()->comment('勋章描述');
            $table->string('icon', 100)->comment('勋章图标');
            $table->string('type', 10)->default('auto')->comment('类型：auto-自动 manual-手动');
            $table->string('condition', 100)->nullable()->comment('自动授予条件标识');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_badges` COMMENT '勋章定义表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_badges');
    }
};
