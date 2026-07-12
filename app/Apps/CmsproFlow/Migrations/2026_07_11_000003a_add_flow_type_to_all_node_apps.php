<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 为全部节点应用添加 flow_type 字段
 *
 * flow_type 决定节点的执行粒度：
 * - 1 = 项目级（逐 item 执行，有多少 item 执行多少次）
 * - 2 = 实例级（整批执行一次，默认）
 *
 * 字段存入 config.fields，复用现有表单机制，无需新增数据库列。
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = 'app_cmspro_flow_node_apps';
        if (!Schema::hasTable($table)) {
            return;
        }

        $rows = DB::table($table)->orderBy('id')->get();

        // 按 alias 定义 flow_type 默认值
        // 1=项目级(逐item)  2=实例级(整批一次)
        $defaults = $this->flowTypeDefaults();

        foreach ($rows as $row) {
            $config = json_decode($row->config, true);
            if (!is_array($config)) {
                continue;
            }

            $fields = $config['fields'] ?? [];

            // 跳过已含 flow_type 的（如 flow_code 已有）
            $hasFlowType = false;
            foreach ($fields as $f) {
                if (($f['name'] ?? '') === 'flow_type') {
                    $hasFlowType = true;
                    break;
                }
            }
            if ($hasFlowType) {
                continue;
            }

            // 取默认值
            $flowType = $defaults[$row->alias] ?? 2;

            // 插入到 fields 最前面
            array_unshift($fields, [
                'name' => 'flow_type',
                'type' => 'select',
                'title' => '执行类型',
                'default' => (string) $flowType,
                'options' => [
                    ['label' => '项目级（逐item执行）', 'value' => '1'],
                    ['label' => '实例级（整批执行一次）', 'value' => '2'],
                ],
            ]);

            $config['fields'] = $fields;
            DB::table($table)->where('id', $row->id)->update([
                'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function down(): void
    {
        $table = 'app_cmspro_flow_node_apps';
        if (!Schema::hasTable($table)) {
            return;
        }

        $rows = DB::table($table)->orderBy('id')->get();
        foreach ($rows as $row) {
            $config = json_decode($row->config, true);
            if (!is_array($config) || !isset($config['fields'])) {
                continue;
            }
            $config['fields'] = array_values(array_filter(
                $config['fields'],
                fn($f) => ($f['name'] ?? '') !== 'flow_type'
            ));
            DB::table($table)->where('id', $row->id)->update([
                'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    /**
     * 各节点应用的 flow_type 默认值
     *
     * 项目级(1)：对每个 item 分别执行（读/写/截图/点击/输入 等）
     * 实例级(2)：整个流程执行一次（启动/结束/列表/查询/打包 等）
     */
    private function flowTypeDefaults(): array
    {
        return [
            // === 在线流程控制 ===
            'flow_start' => 2,
            'flow_end' => 2,
            'flow_relay' => 2,
            'flow_condition' => 2,
            'flow_code' => 1,      // 逐 item 加工是高频场景

            // === 在线功能节点 ===
            'http' => 2,           // HTTP 请求通常执行一次
            'download' => 1,       // 批量下载，逐 item
            'upload' => 1,         // 批量上传，逐 item
            'file_import' => 2,    // 导入启动，一次
            'file_export' => 1,    // 逐 item 输出
            'file_copy' => 1,      // 逐 item 复制
            'folder_open' => 2,    // 打开目录，一次
            'folder_put' => 1,     // 逐 item 写入
            'delete_file' => 1,    // 逐 item 删除
            'zip' => 2,            // 打包是批量操作，一次
            'unzip' => 2,          // 解压一次
            'database' => 2,       // 数据库操作通常一次
            'api_interface' => 2,  // API 调用通常一次
            'app_call' => 2,       // 应用调用一次
            'ai_model' => 2,       // AI 调用通常一次

            // === 桌面端-浏览器 ===
            'desk_browser_open' => 2,               // 打开浏览器实例，一次
            'desk_browser_open_interactive' => 2,    // 同上
            'desk_browser_navigate' => 1,            // 逐 item 导航
            'desk_browser_screenshot' => 1,          // 逐 item 截图
            'desk_browser_execute' => 1,             // 逐 item 执行 JS
            'desk_browser_get_cookies' => 1,         // 逐 item 取 Cookie
            'desk_browser_set_cookies' => 1,         // 逐 item 设 Cookie
            'desk_browser_click' => 1,               // 逐 item 点击
            'desk_browser_input' => 1,               // 逐 item 输入
            'desk_browser_wait_for' => 1,            // 逐 item 等待
            'desk_browser_set_headers' => 2,         // 设请求头通常一次
            'desk_browser_close' => 2,               // 关闭浏览器，一次

            // === 桌面端-文件 ===
            'desk_file_read' => 1,     // 逐 item 读取
            'desk_file_write' => 1,    // 逐 item 写入
            'desk_file_exists' => 2,   // 检查存在性通常一次
            'desk_file_list' => 2,     // 列目录一次
            'desk_file_delete' => 1,   // 逐 item 删除
            'desk_file_mkdir' => 2,    // 创建目录通常一次
            'desk_file_move' => 1,     // 逐 item 移动
            'desk_file_copy' => 1,     // 逐 item 复制
            'desk_file_info' => 2,     // 查信息通常一次

            // === 桌面端-进程 ===
            'desk_process_list' => 2,          // 列进程一次
            'desk_process_start' => 2,         // 启动进程一次
            'desk_process_kill' => 1,          // 逐 item 杀进程
            'desk_process_kill_by_name' => 2,  // 按名杀一次

            // === 桌面端-服务 ===
            'desk_service_list' => 2,    // 列服务一次
            'desk_service_status' => 2,  // 查状态一次
            'desk_service_start' => 2,   // 启动一次
            'desk_service_stop' => 2,    // 停止一次

            // === 桌面端-系统 ===
            'desk_system_exec' => 2,      // 执行命令通常一次
            'desk_system_script' => 2,    // 执行脚本通常一次
            'desk_system_info' => 2,      // 系统信息一次
            'desk_system_network' => 2,   // 网络信息一次
        ];
    }
};
