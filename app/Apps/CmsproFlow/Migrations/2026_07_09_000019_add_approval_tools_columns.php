<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P2-11 人在环路：运行记录与 Agent 实体增加「需审批工具名单」
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_agent_runs')
            && !Schema::hasColumn('app_cmspro_flow_agent_runs', 'approval_tools')) {
            Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
                $table->text('approval_tools')->nullable()->after('tools')->comment('需人工审批的工具名单JSON');
            });
        }

        if (Schema::hasTable('app_cmspro_flow_agent_defs')
            && !Schema::hasColumn('app_cmspro_flow_agent_defs', 'approval_tools')) {
            Schema::table('app_cmspro_flow_agent_defs', function (Blueprint $table) {
                $table->text('approval_tools')->nullable()->after('tools')->comment('需人工审批的工具名单JSON');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('app_cmspro_flow_agent_runs', 'approval_tools')) {
            Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
                $table->dropColumn('approval_tools');
            });
        }
        if (Schema::hasColumn('app_cmspro_flow_agent_defs', 'approval_tools')) {
            Schema::table('app_cmspro_flow_agent_defs', function (Blueprint $table) {
                $table->dropColumn('approval_tools');
            });
        }
    }
};
