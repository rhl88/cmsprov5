<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 更新节点应用 config.fields，使其与 Handler 实际需要的字段对齐
 *
 * 修复内容：
 * 1. http — 补充 timeout 字段
 * 2. api_interface — 补充 timeout 字段
 * 3. app_call — 补充 timeout 字段
 * 4. ai_model — 补充 max_tool_rounds 字段
 * 5. flow_start — 补充 input_schema 字段（输入参数模板）
 * 6. flow_end — 补充 output_schema 字段（输出变量声明）
 * 7. flow_relay — 补充 remark 字段（节点备注/变量映射说明）
 * 8. flow_condition — fields 保持为空（前端已有专门分支规则配置区）
 *
 * 同时为所有有 select 字段的节点补充 PATCH 方法选项（与 Handler 支持的 method 列表对齐）
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = 'app_cmspro_flow_node_apps';

        $updates = [
            // HTTP请求 — 补 timeout
            'http' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'url', 'title' => '请求URL', 'type' => 'text', 'placeholder' => 'https://api.example.com/users'],
                    ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'options' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'HEAD']],
                    ['name' => 'headers', 'title' => '请求头', 'type' => 'textarea', 'placeholder' => '每行一个，格式：Key: Value'],
                    ['name' => 'body', 'title' => '请求体', 'type' => 'textarea', 'placeholder' => '支持 JSON / 纯文本'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                ],
            ],

            // API接口 — 补 timeout
            'api_interface' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'url', 'title' => '接口地址', 'type' => 'text', 'placeholder' => 'https://api.example.com/data'],
                    ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'options' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH']],
                    ['name' => 'params', 'title' => '参数(JSON)', 'type' => 'textarea', 'placeholder' => '{"key": "value"}'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                ],
            ],

            // 应用调用 — 补 timeout
            'app_call' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'app_id', 'title' => '目标应用', 'type' => 'app_select'],
                    ['name' => 'api_endpoint', 'title' => 'API端点', 'type' => 'api_select'],
                    ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'options' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH']],
                    ['name' => 'params', 'title' => '参数(JSON)', 'type' => 'textarea', 'placeholder' => '{"key": "value"}'],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 30],
                ],
            ],

            // 数据库操作 — 补 placeholder
            'database' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'connection', 'title' => '数据库连接', 'type' => 'text', 'default' => '默认', 'placeholder' => '留空使用默认连接'],
                    ['name' => 'sql', 'title' => 'SQL语句', 'type' => 'textarea', 'placeholder' => '仅支持 SELECT 查询，如 SELECT * FROM users WHERE id = ?'],
                ],
            ],

            // AI模型调用 — 补 max_tool_rounds
            'ai_model' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'model', 'title' => '模型名称', 'type' => 'text', 'default' => 'deepseek-chat', 'placeholder' => 'deepseek-chat / gpt-4o 等'],
                    ['name' => 'system_prompt', 'title' => '系统提示词', 'type' => 'textarea', 'default' => '你是一个有用的AI助手。'],
                    ['name' => 'user_message', 'title' => '用户消息', 'type' => 'textarea', 'placeholder' => '留空则自动取上游节点输出'],
                    ['name' => 'temperature', 'title' => '温度', 'type' => 'number', 'default' => 0.7, 'placeholder' => '0~2，越高越发散'],
                    ['name' => 'max_tokens', 'title' => '最大Token数', 'type' => 'number', 'default' => 4096],
                    ['name' => 'stream', 'title' => '流式输出', 'type' => 'switch', 'default' => false],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'default' => 60],
                    ['name' => 'max_tool_rounds', 'title' => '工具调用轮数', 'type' => 'number', 'default' => 5, 'placeholder' => '启用工具时的最大回填轮数（1~10）'],
                ],
            ],

            // 开始节点 — 补输入参数模板
            'flow_start' => [
                'inputs' => 0, 'outputs' => 1,
                'fields' => [
                    ['name' => 'input_schema', 'title' => '输入参数', 'type' => 'textarea', 'placeholder' => 'JSON 格式的输入参数模板，如 {"content": "待处理文本"}\n留空表示无固定参数'],
                ],
            ],

            // 结束节点 — 补输出变量声明
            'flow_end' => [
                'inputs' => 1, 'outputs' => 0,
                'fields' => [
                    ['name' => 'output_schema', 'title' => '输出变量', 'type' => 'textarea', 'placeholder' => '声明流程输出字段，如 {"summary": "摘要结果"}\n留空则输出最后节点的原始结果'],
                ],
            ],

            // 节点流转 — 补备注
            'flow_relay' => [
                'inputs' => 1, 'outputs' => 1,
                'fields' => [
                    ['name' => 'remark', 'title' => '备注', 'type' => 'textarea', 'placeholder' => '节点备注或变量映射说明（可选）'],
                ],
            ],

            // 条件分支 — fields 保持为空（前端有专门配置区）
            'flow_condition' => [
                'inputs' => 1, 'outputs' => 2,
                'fields' => [],
            ],
        ];

        foreach ($updates as $alias => $config) {
            DB::table($table)->where('alias', $alias)->update([
                'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
                'update_time' => now()->format('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down(): void
    {
        // 不可逆：恢复需手动重跑 Install.php 的 seedDefaultNodes
    }
};
