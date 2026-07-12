<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 为已安装环境补插「条件分支」节点应用（Agent Runtime · P0-4）
 *
 * 首装由 Install.php seedNodeApps 处理；本迁移用于升级已有环境，幂等插入。
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = 'app_cmspro_flow_node_apps';
        if (!Schema::hasTable($table)) {
            return;
        }

        // 已存在则跳过（幂等）
        $exists = DB::table($table)->where('alias', 'flow_condition')->exists();
        if ($exists) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        DB::table($table)->insert([
            'class_id' => 1,
            'name' => '条件分支',
            'alias' => 'flow_condition',
            'config' => json_encode(['inputs' => 1, 'outputs' => 2, 'fields' => []]),
            'port_type' => 'all',
            'handler' => 'ConditionHandler',
            'status' => 1,
            'sort' => 4,
            'create_time' => $now,
            'update_time' => $now,
        ]);
    }

    public function down(): void
    {
        $table = 'app_cmspro_flow_node_apps';
        if (!Schema::hasTable($table)) {
            return;
        }
        DB::table($table)->where('alias', 'flow_condition')->delete();
    }
};
