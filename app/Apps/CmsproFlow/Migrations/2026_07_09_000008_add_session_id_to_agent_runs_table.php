<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }
        if (Schema::hasColumn('app_cmspro_flow_agent_runs', 'session_id')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
            $table->string('session_id', 64)->default('')->after('user_id')->comment('会话标识（关联会话记忆）');
            $table->index('session_id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_agent_runs')) {
            return;
        }
        if (!Schema::hasColumn('app_cmspro_flow_agent_runs', 'session_id')) {
            return;
        }

        Schema::table('app_cmspro_flow_agent_runs', function (Blueprint $table) {
            $table->dropIndex(['session_id']);
            $table->dropColumn('session_id');
        });
    }
};
