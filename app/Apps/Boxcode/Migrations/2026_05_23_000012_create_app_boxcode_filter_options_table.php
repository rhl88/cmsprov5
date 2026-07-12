<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_filter_options')) {
            return;
        }

        Schema::create('app_boxcode_filter_options', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('选项名称');
            $table->string('slug', 50)->comment('URL友好标识');
            $table->string('group', 30)->comment('分组：os-操作系统 language-编程语言 database-数据库');
            $table->string('parent', 30)->nullable()->comment('父选项标识');
            $table->string('platform', 20)->nullable()->comment('适用平台');
            $table->string('icon', 50)->nullable()->comment('选项图标');
            $table->integer('sort_order')->default(0)->comment('排序值，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->unique(['slug', 'group']);
            $table->index(['group', 'parent'], 'idx_filter_group_parent');
            $table->index(['platform', 'group'], 'idx_filter_platform_group');
        });
        DB::statement("ALTER TABLE `app_boxcode_filter_options` COMMENT '软件仓库-筛选选项表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_filter_options');
    }
};
