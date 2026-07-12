<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agent_run_steps')) {
            return;
        }

        Schema::create('app_cmspro_flow_agent_run_steps', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('run_id')->default(0)->comment('关联 agent_runs.id');
            $table->unsignedInteger('step_no')->default(0)->comment('步序（从1起）');
            $table->string('type', 20)->default('')->comment('步骤类型：thought/action/observation/final');
            $table->text('thought')->nullable()->comment('LLM 思考内容');
            $table->string('tool_name', 100)->nullable()->comment('本步调用的工具名');
            $table->json('tool_arguments')->nullable()->comment('工具入参');
            $table->unsignedTinyInteger('tool_success')->default(0)->comment('工具执行成功：1-成功 0-失败');
            $table->longText('observation')->nullable()->comment('工具返回（截断）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('run_id');
            $table->index(['run_id', 'step_no'], 'idx_run_step');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_agent_run_steps` COMMENT '工作流-Agent运行步骤追踪表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_agent_run_steps');
    }
};
