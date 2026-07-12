<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_pointshop_categories')) {
            return;
        }

        Schema::create('app_cmspro_pointshop_categories', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('分类名称');
            $table->string('icon', 255)->nullable()->comment('分类图标');
            $table->integer('sort')->default(0)->comment('排序值，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('sort', 'idx_sort');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_pointshop_categories` COMMENT '积分商城-商品分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_pointshop_categories');
    }
};
