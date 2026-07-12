<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_node_app_classes')) {
            return;
        }

        Schema::create('app_cmspro_flow_node_app_classes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('parent_id')->default(0)->comment('父分类ID（0为顶级）');
            $table->string('name', 50)->comment('分类名称（基础应用/网络/文件/数据接口/应用调用）');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('parent_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_node_app_classes` COMMENT '工作流-节点应用分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_node_app_classes');
    }
};
