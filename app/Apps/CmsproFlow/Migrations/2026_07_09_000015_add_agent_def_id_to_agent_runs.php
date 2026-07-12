<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P2-9 Agent 实体：运行记录表增加 agent_def_id（回溯运行来源 + 记忆写入依据）
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }
        if (Schema::hasColumn('app_cmspro_flow_agent_runs', 'agent_def_id')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
            $table->integer('agent_def_id')->default(0)->after('flow_id')->comment('引用的Agent实体ID，0=手填参数');
            $table->index('agent_def_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('app_cmspro_flow_agent_runs', 'agent_def_id')) {
            Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
                $table->dropIndex(['agent_def_id']);
                $table->dropColumn('agent_def_id');
            });
        }
    }
};
