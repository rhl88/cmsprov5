<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 移除条件分支节点应用
 *
 * 条件路由已由连线代码实现，不再需要独立的条件分支节点。
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('app_cmspro_flow_node_apps')
            ->where('alias', 'flow_condition')
            ->delete();
    }

    public function down(): void
    {
        // 恢复条件分支节点应用
        DB::table('app_cmspro_flow_node_apps')->insert([
            'class_id' => 0,
            'name' => '条件分支',
            'alias' => 'flow_condition',
            'config' => json_encode(['description' => '条件分支节点（已废弃，由连线代码替代）', 'fields' => []], JSON_UNESCAPED_UNICODE),
            'port_type' => 'all',
            'handler' => 'ConditionHandler',
            'status' => 0,
            'sort' => 21,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }
};
