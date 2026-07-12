<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P2-11 人在环路：Agent 审批表
 *
 * 当 Agent 准备调用「需审批工具」时暂停，写入一条待审批记录，
 * 等待人工 approve/reject，据此恢复或终止运行。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agent_approvals')) {
            return;
        }

        Schema::create('app_cmspro_flow_agent_approvals', function (Blueprint $table) {
            $table->id();
            $table->integer('run_id')->default(0)->comment('归属运行ID');
            $table->integer('user_id')->default(0)->comment('归属用户ID');
            $table->integer('step_no')->default(0)->comment('暂停时的步序号');
            $table->text('tool_calls')->nullable()->comment('待审批的工具调用清单JSON');
            $table->text('summary')->nullable()->comment('待审批工具摘要（用于展示）');
            $table->tinyInteger('status')->default(0)->comment('审批状态：0待审批 1已通过 2已拒绝');
            $table->string('decided_by', 64)->nullable()->comment('审批操作人');
            $table->string('comment', 500)->nullable()->comment('审批意见');
            $table->dateTime('decided_at')->nullable()->comment('审批时间');
            $table->dateTime('create_time')->nullable()->comment('创建时间');
            $table->dateTime('update_time')->nullable()->comment('更新时间');

            $table->index('run_id');
            $table->index(['user_id', 'status']);
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_agent_approvals` COMMENT = 'Agent审批记录（P2-11人在环路）'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_agent_approvals');
    }
};
