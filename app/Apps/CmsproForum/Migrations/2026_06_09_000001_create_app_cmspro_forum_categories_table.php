<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_categories')) {
            return;
        }

        Schema::create('app_cmspro_forum_categories', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('parent_id')->default(0)->comment('父版块ID，0为顶级');
            $table->string('name', 50)->comment('版块名称');
            $table->string('slug', 50)->unique('slug')->comment('URL标识');
            $table->string('description', 255)->nullable()->comment('版块描述');
            $table->string('icon', 100)->nullable()->comment('图标');
            $table->integer('sort')->default(0)->comment('排序');
            $table->integer('topic_count')->default(0)->comment('帖子数');
            $table->integer('reply_count')->default(0)->comment('回复数');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('parent_id', 'idx_parent_id');
            $table->index('sort', 'idx_sort');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_categories` COMMENT '版块分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_categories');
    }
};
