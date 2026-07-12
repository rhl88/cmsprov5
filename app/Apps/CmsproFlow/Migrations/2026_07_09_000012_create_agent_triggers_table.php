<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-7 真实调度：Agent 触发器表
 *
 * 统一存储三种触发方式（cron/webhook/event）与 Agent 运行参数的绑定关系。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agent_triggers')) {
            return;
        }

        Schema::create('app_cmspro_flow_agent_triggers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('user_id')->default(0)->comment('归属用户ID');
            $table->integer('flow_id')->default(0)->comment('关联工作流ID，0=纯Agent触发器');
            $table->string('name', 100)->comment('触发器名称');
            $table->tinyInteger('type')->default(1)->comment('触发类型：1=cron 2=webhook 3=event');
            $table->tinyInteger('status')->default(1)->comment('状态：0=停用 1=启用');
            $table->string('cron_expression', 50)->nullable()->comment('cron类型：Cron表达式');
            $table->integer('task_id')->default(0)->comment('cron类型：对应CmsproTaskmgr任务ID');
            $table->string('webhook_token', 64)->nullable()->comment('webhook类型：签名token');
            $table->string('event_name', 150)->nullable()->comment('event类型：监听的事件名');
            $table->text('goal')->comment('Agent运行目标，可含{{payload.xxx}}占位符');
            $table->text('system_prompt')->nullable()->comment('系统提示词');
            $table->string('model', 100)->nullable()->comment('模型，空则用默认');
            $table->text('tools')->nullable()->comment('工具白名单JSON数组');
            $table->integer('max_steps')->nullable()->comment('步数上限覆盖');
            $table->dateTime('last_triggered_at')->nullable()->comment('最近触发时间');
            $table->integer('trigger_count')->default(0)->comment('累计触发次数');
            $table->dateTime('create_time')->nullable();
            $table->dateTime('update_time')->nullable();

            $table->index('user_id');
            $table->index('type');
            $table->unique('webhook_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_agent_triggers');
    }
};
