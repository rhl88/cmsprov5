<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_trace_steps')) {
            return;
        }
        if (Schema::hasColumn('app_cmspro_flow_trace_steps', 'result_data')) {
            return;
        }

        Schema::table('app_cmspro_flow_trace_steps', function (Blueprint $table) {
            $table->longText('result_data')->nullable()->after('message')->comment('节点返回数据（JSON，kind=node 时有效，供运行调试双击查看）');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('app_cmspro_flow_trace_steps') && Schema::hasColumn('app_cmspro_flow_trace_steps', 'result_data')) {
            Schema::table('app_cmspro_flow_trace_steps', function (Blueprint $table) {
                $table->dropColumn('result_data');
            });
        }
    }
};
