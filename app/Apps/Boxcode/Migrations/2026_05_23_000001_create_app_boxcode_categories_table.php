<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_categories')) {
            return;
        }

        Schema::create('app_boxcode_categories', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('分类名称');
            $table->string('slug', 50)->unique()->comment('URL友好标识（唯一）');
            $table->string('description', 255)->nullable()->comment('分类描述');
            $table->string('icon', 255)->nullable()->comment('分类图标');
            $table->string('platform', 20)->comment('适用平台：windows/linux/mac/cross-platform');
            $table->unsignedBigInteger('parent_id')->nullable()->comment('父分类ID，用于树形结构');
            $table->integer('sort_order')->default(0)->comment('排序值，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->index('platform', 'idx_category_platform');
            $table->index('parent_id', 'idx_category_parent');
        });
        DB::statement("ALTER TABLE `app_boxcode_categories` COMMENT '软件仓库-分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_categories');
    }
};
