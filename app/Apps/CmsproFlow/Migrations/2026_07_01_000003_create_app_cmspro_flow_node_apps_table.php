<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_node_apps')) {
            return;
        }

        Schema::create('app_cmspro_flow_node_apps', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('class_id')->default(0)->comment('分类ID，关联node_app_classes表');
            $table->string('name', 100)->comment('节点名称');
            $table->string('alias', 50)->comment('节点别名（唯一标识，如http/file_import/flow_start）');
            $table->json('config')->nullable()->comment('节点配置（端口定义、表单字段schema）');
            $table->string('port_type', 10)->default('all')->comment('端口类型：in/out/all');
            $table->string('handler', 100)->default('')->comment('在线执行处理器类名（如HttpHandler，桌面端专属节点为空）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->unsignedInteger('sort')->default(0)->comment('排序值');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('class_id');
            $table->index('alias');
            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_node_apps` COMMENT '工作流-节点应用库表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_node_apps');
    }
};
