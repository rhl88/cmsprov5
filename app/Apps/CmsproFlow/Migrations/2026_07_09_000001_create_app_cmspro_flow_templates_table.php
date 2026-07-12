<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_templates')) {
            return;
        }

        Schema::create('app_cmspro_flow_templates', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('模板名称');
            $table->string('alias', 50)->unique()->comment('模板标识');
            $table->string('category', 50)->default('common')->comment('分类：common-通用 cron-定时采集 ai-智能分析 notice-通知 webhook-HTTP入口');
            $table->text('description')->nullable()->comment('模板描述');
            $table->string('icon', 50)->default('fa fa-cube')->comment('图标');
            $table->unsignedTinyInteger('sort')->default(0)->comment('排序权重');
            $table->text('trigger_type')->nullable()->comment('触发方式模板 JSON：{"type":"manual|cron|webhook","config":{}}');
            $table->text('flow_definition')->comment('工作流节点拓扑定义 JSON：含 nodes/edges 完整结构');
            $table->text('prompt_hint')->nullable()->comment('用户输入提示词模板，含参数占位符 {param}');
            $table->text('params_schema')->nullable()->comment('参数声明 JSON Schema，定义用户需提供的参数');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('category');
            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_templates` COMMENT '工作流-Agent模板库'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_templates');
    }
};
