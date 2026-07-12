<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_trace_steps')) {
            return;
        }

        Schema::create('app_cmspro_flow_trace_steps', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('log_id')->default(0)->comment('执行日志ID（关联 app_cmspro_flow_logs）');
            $table->unsignedBigInteger('flow_id')->default(0)->comment('流程ID');
            $table->unsignedInteger('step_no')->default(0)->comment('步骤序号（从1递增）');
            $table->string('kind', 10)->default('node')->comment('轨迹类型：node-节点 line-连线');
            $table->string('node_no', 50)->default('')->comment('节点编号（kind=node 时有效）');
            $table->string('app_alias', 50)->default('')->comment('节点应用别名');
            $table->string('from_node_no', 50)->default('')->comment('连线源节点编号（kind=line 时有效）');
            $table->string('to_node_no', 50)->default('')->comment('连线目标节点编号（kind=line 时有效）');
            $table->unsignedTinyInteger('status')->default(1)->comment('执行状态：0-失败 1-成功 2-跳过');
            $table->text('message')->nullable()->comment('执行信息/结果摘要');
            $table->unsignedInteger('duration')->default(0)->comment('耗时（毫秒）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('log_id');
            $table->index('flow_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_trace_steps` COMMENT '工作流-执行轨迹步骤表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_trace_steps');
    }
};
