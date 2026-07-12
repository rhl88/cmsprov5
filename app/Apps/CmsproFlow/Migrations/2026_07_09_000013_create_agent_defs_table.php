<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P2-9 Agent 实体：可复用 Agent 定义表
 *
 * 把散落在运行请求/触发器上的 Agent 配置（persona + 工具白名单 + 模型 + 步数上限）
 * 抽成可复用实体，运行页/触发器可通过 agent_def_id 引用。
 *
 * 注意：与既有 app_cmspro_flow_agents（AI 创建工作流记录）语义无关，故独立表名。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agent_defs')) {
            return;
        }

        Schema::create('app_cmspro_flow_agent_defs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('user_id')->default(0)->comment('归属用户ID');
            $table->string('name', 100)->comment('Agent名称');
            $table->string('description', 255)->nullable()->comment('描述');
            $table->text('persona')->nullable()->comment('角色设定（system_prompt）');
            $table->string('model', 100)->nullable()->comment('模型，空则用默认');
            $table->text('tools')->nullable()->comment('工具白名单JSON数组');
            $table->integer('max_steps')->nullable()->comment('步数上限，空则用配置默认');
            $table->tinyInteger('status')->default(1)->comment('状态：0=停用 1=启用');
            $table->integer('run_count')->default(0)->comment('累计运行次数');
            $table->dateTime('last_run_at')->nullable()->comment('最近运行时间');
            $table->dateTime('create_time')->nullable();
            $table->dateTime('update_time')->nullable();

            $table->index('user_id');
            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_agent_defs` COMMENT '工作流-可复用Agent实体定义'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_agent_defs');
    }
};
