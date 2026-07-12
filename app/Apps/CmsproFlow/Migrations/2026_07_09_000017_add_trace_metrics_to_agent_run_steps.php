<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P2-10 可观测性：运行步骤表增加逐步 Trace 指标
 *
 * 为 ReAct 每一步补充耗时（latency_ms）、token 用量（prompt/completion/total）
 * 与失败错误明细（error），支撑运行详情页的逐步 Tracing 展示。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_run_steps')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_run_steps', function (Blueprint $table) {
            if (!Schema::hasColumn('app_cmspro_flow_agent_run_steps', 'latency_ms')) {
                $table->integer('latency_ms')->default(0)->after('observation')->comment('本步耗时（毫秒）：LLM步含调用耗时，工具步含执行耗时');
            }
            if (!Schema::hasColumn('app_cmspro_flow_agent_run_steps', 'prompt_tokens')) {
                $table->integer('prompt_tokens')->default(0)->after('latency_ms')->comment('本步LLM输入token（工具步为0）');
            }
            if (!Schema::hasColumn('app_cmspro_flow_agent_run_steps', 'completion_tokens')) {
                $table->integer('completion_tokens')->default(0)->after('prompt_tokens')->comment('本步LLM输出token（工具步为0）');
            }
            if (!Schema::hasColumn('app_cmspro_flow_agent_run_steps', 'total_tokens')) {
                $table->integer('total_tokens')->default(0)->after('completion_tokens')->comment('本步LLM总token（工具步为0）');
            }
            if (!Schema::hasColumn('app_cmspro_flow_agent_run_steps', 'error')) {
                $table->string('error', 2000)->nullable()->after('total_tokens')->comment('本步错误明细片段（失败时）');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_run_steps')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_run_steps', function (Blueprint $table) {
            foreach (['latency_ms', 'prompt_tokens', 'completion_tokens', 'total_tokens', 'error'] as $col) {
                if (Schema::hasColumn('app_cmspro_flow_agent_run_steps', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
