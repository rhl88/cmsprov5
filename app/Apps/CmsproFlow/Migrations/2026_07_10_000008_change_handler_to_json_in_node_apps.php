<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 将 app_cmspro_flow_node_apps 表的 handler 字段改为 JSON
 *
 * 原 handler 存储单个类名字符串，现改为 JSON 数组存储多选值：
 * ["online","windows","linux"]
 * 
 * - online：服务端在线执行（对应原 handler 非空）
 * - windows：Windows 桌面端执行
 * - linux：Linux 桌面端执行
 * 
 * 空数组或 null 表示仅桌面端但不区分平台（兼容旧数据）
 * 已有 handler 非空的数据兼容：自动转为 ["online"]
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = 'app_cmspro_flow_node_apps';

        // 先从原 handler 字段读取数据，将非空值映射为 ["online"]
        $rows = DB::table($table)->get(['id', 'handler']);
        foreach ($rows as $row) {
            $newHandler = [];
            if (!empty($row->handler)) {
                $newHandler = ['online'];
            }
            DB::table($table)
                ->where('id', $row->id)
                ->update(['handler' => json_encode($newHandler, JSON_UNESCAPED_UNICODE)]);
        }

        // 修改字段类型为 JSON
        Schema::table($table, function (Blueprint $table) {
            $table->json('handler')->nullable()->comment('执行环境支持：["online","windows","linux"] 多选')->change();
        });
    }

    public function down(): void
    {
        $table = 'app_cmspro_flow_node_apps';

        // 回滚：将 JSON 数组还原为字符串（取第一个值或空）
        $rows = DB::table($table)->get(['id', 'handler']);
        foreach ($rows as $row) {
            $handlers = json_decode($row->handler, true) ?: [];
            $handlerStr = '';
            if (in_array('online', $handlers, true)) {
                $handlerStr = 'OnlineHandler'; // 通用回滚值
            }
            DB::table($table)
                ->where('id', $row->id)
                ->update(['handler' => $handlerStr]);
        }

        Schema::table($table, function (Blueprint $table) {
            $table->string('handler', 100)->default('')->comment('在线执行处理器类名')->change();
        });
    }
};
