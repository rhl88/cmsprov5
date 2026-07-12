<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-6 护栏强化：agent_runs 增加终止原因结构化字段
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }
        if (Schema::hasColumn('app_cmspro_flow_agent_runs', 'stop_reason')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
            $table->string('stop_reason', 30)->nullable()->after('status')->comment('终止原因码：completed/max_steps/token_budget/loop_detected/timeout/llm_error/exception/invalid');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }
        if (!Schema::hasColumn('app_cmspro_flow_agent_runs', 'stop_reason')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
            $table->dropColumn('stop_reason');
        });
    }
};
