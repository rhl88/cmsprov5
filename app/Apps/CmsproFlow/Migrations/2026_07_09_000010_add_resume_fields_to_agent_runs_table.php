<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-5 状态持久化/续跑：agent_runs 增加消息快照与续跑游标字段
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }

        if (!Schema::hasColumn('app_cmspro_flow_agent_runs', 'messages_snapshot')) {
            Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
                $table->longText('messages_snapshot')->nullable()->after('final_output')->comment('ReAct 消息上下文快照(JSON)，续跑用');
            });
        }

        if (!Schema::hasColumn('app_cmspro_flow_agent_runs', 'next_step')) {
            Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
                $table->integer('next_step')->default(0)->after('steps_count')->comment('下次续跑起始步序(=已完成循环轮数)');
            });
        }

        if (!Schema::hasColumn('app_cmspro_flow_agent_runs', 'resume_count')) {
            Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
                $table->integer('resume_count')->default(0)->after('next_step')->comment('已续跑次数');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }

        foreach (['messages_snapshot', 'next_step', 'resume_count'] as $column) {
            if (Schema::hasColumn('app_cmspro_flow_agent_runs', $column)) {
                Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
