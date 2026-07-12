<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agents')) {
            return;
        }

        Schema::create('app_cmspro_flow_agents', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('所属用户ID');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('生成的工作流ID');
            $table->unsignedBigInteger('template_id')->default(0)->comment('匹配的模板ID，0=纯LLM生成');
            $table->string('source', 20)->default('llm')->comment('生成方式：llm-纯LLM匹配 template-模板匹配 manual-手动创建');
            $table->text('user_prompt')->comment('用户原始输入');
            $table->text('llm_response')->nullable()->comment('LLM 原始返回 JSON');
            $table->text('parsed_definition')->nullable()->comment('解析后的节点定义 JSON');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待创建 1-已创建工作流 2-创建失败');
            $table->text('error_message')->nullable()->comment('创建失败时的错误信息');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id');
            $table->index('flow_id');
            $table->index('template_id');
            $table->index('source');
            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_agents` COMMENT '工作流-AI创建工作流记录'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_agents');
    }
};
