<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P2-9 Agent 实体：会话记忆表增加 agent_def_id（记忆域隔离）
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_memories')) {
            return;
        }
        if (Schema::hasColumn('app_cmspro_flow_agent_memories', 'agent_def_id')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_memories', function (Blueprint $table) {
            $table->integer('agent_def_id')->default(0)->after('flow_id')->comment('归属Agent实体ID，0=无（按session隔离）');
            $table->index('agent_def_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('app_cmspro_flow_agent_memories', 'agent_def_id')) {
            Schema::table('app_cmspro_flow_agent_memories', function (Blueprint $table) {
                $table->dropIndex(['agent_def_id']);
                $table->dropColumn('agent_def_id');
            });
        }
    }
};
