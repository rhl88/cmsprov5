<?php

namespace App\Apps\CmsproFlow;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Install
{
    /**
     * 安装：执行迁移并创建默认节点数据
     */
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultNodes();
        $this->seedDefaultTemplates();
    }

    /**
     * 卸载：回滚迁移
     */
    public function uninstall(): void
    {
        $this->rollbackMigrations();
    }

    /**
     * 升级：执行增量迁移
     */
    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
    }

    /**
     * 执行迁移文件
     */
    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('工作流应用迁移执行失败', [
                        'app' => 'cmspro.flow',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 回滚迁移文件
     */
    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('工作流应用迁移回滚失败', [
                        'app' => 'cmspro.flow',
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 创建默认节点应用分类和基础节点应用
     */
    protected function seedDefaultNodes(): void
    {
        $classTable = 'app_cmspro_flow_node_app_classes';
        $appTable = 'app_cmspro_flow_node_apps';

        // 已有数据则跳过
        if (DB::table($classTable)->exists()) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');

        // 节点应用分类
        $classes = [
            ['id' => 1, 'parent_id' => 0, 'name' => '基础应用', 'sort' => 1, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
            ['id' => 2, 'parent_id' => 0, 'name' => '网络应用', 'sort' => 2, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
            ['id' => 3, 'parent_id' => 0, 'name' => '文件应用', 'sort' => 3, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
            ['id' => 4, 'parent_id' => 0, 'name' => '数据接口', 'sort' => 4, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
            ['id' => 5, 'parent_id' => 0, 'name' => '应用调用', 'sort' => 5, 'status' => 1, 'create_time' => $now, 'update_time' => $now],
        ];
        DB::table($classTable)->insert($classes);

        // 基础节点应用（含在线执行处理器 handler 字段）
        $apps = [
            // 基础应用
            ['class_id' => 1, 'name' => '开始', 'alias' => 'flow_start', 'config' => json_encode(['inputs' => 0, 'outputs' => 1, 'fields' => []]), 'port_type' => 'out', 'handler' => 'StartHandler', 'status' => 1, 'sort' => 1, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 1, 'name' => '结束', 'alias' => 'flow_end', 'config' => json_encode(['inputs' => 1, 'outputs' => 0, 'fields' => []]), 'port_type' => 'in', 'handler' => 'EndHandler', 'status' => 1, 'sort' => 2, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 1, 'name' => '节点流转', 'alias' => 'flow_relay', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => []]), 'port_type' => 'all', 'handler' => 'RelayHandler', 'status' => 1, 'sort' => 3, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 1, 'name' => '条件分支', 'alias' => 'flow_condition', 'config' => json_encode(['inputs' => 1, 'outputs' => 2, 'fields' => []]), 'port_type' => 'all', 'handler' => 'ConditionHandler', 'status' => 1, 'sort' => 4, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 1, 'name' => '执行代码', 'alias' => 'flow_code', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'code', 'title' => 'PHP代码', 'type' => 'code']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 5, 'create_time' => $now, 'update_time' => $now],
            // 网络应用
            ['class_id' => 2, 'name' => 'HTTP请求', 'alias' => 'http', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'url', 'title' => '请求URL', 'type' => 'text'], ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'options' => ['GET', 'POST', 'PUT', 'DELETE']], ['name' => 'headers', 'title' => '请求头', 'type' => 'textarea'], ['name' => 'body', 'title' => '请求体', 'type' => 'textarea']]]), 'port_type' => 'all', 'handler' => 'HttpHandler', 'status' => 1, 'sort' => 1, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 2, 'name' => '文件下载', 'alias' => 'download', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'url', 'title' => '下载地址', 'type' => 'text'], ['name' => 'save_path', 'title' => '保存路径', 'type' => 'text']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 2, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 2, 'name' => '文件上传', 'alias' => 'upload', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'file_path', 'title' => '本地文件', 'type' => 'text'], ['name' => 'url', 'title' => '上传地址', 'type' => 'text']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 3, 'create_time' => $now, 'update_time' => $now],
            // 文件应用
            ['class_id' => 3, 'name' => '文件导入', 'alias' => 'file_import', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'path', 'title' => '文件路径', 'type' => 'text'], ['name' => 'driver', 'title' => '驱动', 'type' => 'select', 'options' => ['XML', 'JSON', '逐个', '文件锁']]]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 1, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 3, 'name' => '文件导出', 'alias' => 'file_export', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'path', 'title' => '导出路径', 'type' => 'text'], ['name' => 'content', 'title' => '内容', 'type' => 'textarea']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 2, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 3, 'name' => '文件复制', 'alias' => 'file_copy', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'source', 'title' => '源路径', 'type' => 'text'], ['name' => 'target', 'title' => '目标路径', 'type' => 'text']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 3, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 3, 'name' => '打开目录', 'alias' => 'folder_open', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'path', 'title' => '目录路径', 'type' => 'text']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 4, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 3, 'name' => '写入目录', 'alias' => 'folder_put', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'path', 'title' => '目录路径', 'type' => 'text'], ['name' => 'content', 'title' => '内容', 'type' => 'textarea']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 5, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 3, 'name' => '删除文件', 'alias' => 'delete_file', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'path', 'title' => '文件路径', 'type' => 'text']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 6, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 3, 'name' => '压缩文件', 'alias' => 'zip', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'source', 'title' => '源路径', 'type' => 'text'], ['name' => 'target', 'title' => '压缩包路径', 'type' => 'text']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 7, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 3, 'name' => '解压文件', 'alias' => 'unzip', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'source', 'title' => '压缩包路径', 'type' => 'text'], ['name' => 'target', 'title' => '解压目录', 'type' => 'text']]]), 'port_type' => 'all', 'handler' => '', 'status' => 1, 'sort' => 8, 'create_time' => $now, 'update_time' => $now],
            // 数据接口
            ['class_id' => 4, 'name' => '数据库操作', 'alias' => 'database', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'connection', 'title' => '数据库连接', 'type' => 'text', 'value' => '默认'], ['name' => 'sql', 'title' => 'SQL语句', 'type' => 'textarea']]]), 'port_type' => 'all', 'handler' => 'DatabaseHandler', 'status' => 1, 'sort' => 1, 'create_time' => $now, 'update_time' => $now],
            ['class_id' => 4, 'name' => 'API接口', 'alias' => 'api_interface', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'url', 'title' => '接口地址', 'type' => 'text'], ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'options' => ['GET', 'POST', 'PUT', 'DELETE']], ['name' => 'params', 'title' => '参数(JSON)', 'type' => 'textarea']]]), 'port_type' => 'all', 'handler' => 'ApiHandler', 'status' => 1, 'sort' => 2, 'create_time' => $now, 'update_time' => $now],
            // 应用调用
            ['class_id' => 5, 'name' => '应用调用', 'alias' => 'app_call', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'app_id', 'title' => '目标应用', 'type' => 'app_select'], ['name' => 'api_endpoint', 'title' => 'API端点', 'type' => 'api_select'], ['name' => 'method', 'title' => '请求方法', 'type' => 'select', 'options' => ['GET', 'POST', 'PUT', 'DELETE']], ['name' => 'params', 'title' => '参数(JSON)', 'type' => 'textarea']]]), 'port_type' => 'all', 'handler' => 'AppCallHandler', 'status' => 1, 'sort' => 1, 'create_time' => $now, 'update_time' => $now],
        ];
        DB::table($appTable)->insert($apps);

        // AI 模型节点（归入基础应用类）
        DB::table($appTable)->insert([
            ['class_id' => 1, 'name' => 'AI模型调用', 'alias' => 'ai_model', 'config' => json_encode(['inputs' => 1, 'outputs' => 1, 'fields' => [['name' => 'model', 'title' => '模型名称', 'type' => 'text', 'value' => 'deepseek-chat'], ['name' => 'system_prompt', 'title' => '系统提示词', 'type' => 'textarea', 'value' => '你是一个有用的AI助手。'], ['name' => 'user_message', 'title' => '用户消息', 'type' => 'textarea'], ['name' => 'temperature', 'title' => '温度', 'type' => 'number', 'value' => 0.7], ['name' => 'max_tokens', 'title' => '最大Token数', 'type' => 'number', 'value' => 4096], ['name' => 'stream', 'title' => '流式输出', 'type' => 'switch', 'value' => false], ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'value' => 60]]]), 'port_type' => 'all', 'handler' => 'AiHandler', 'status' => 1, 'sort' => 5, 'create_time' => $now, 'update_time' => $now],
        ]);
    }

    /**
     * 创建默认 Agent 模板
     */
    protected function seedDefaultTemplates(): void
    {
        $table = 'app_cmspro_flow_templates';
        if (DB::table($table)->exists()) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');

        $templates = [
            // 手动触发类
            [
                'name' => 'AI 内容摘要',
                'alias' => 'ai_content_summary',
                'category' => 'common',
                'description' => '输入一段文本，用 AI 自动生成摘要',
                'icon' => 'fa fa-file-text',
                'sort' => 1,
                'trigger_type' => json_encode(['type' => 'manual']),
                'flow_definition' => json_encode([
                    'nodes' => [
                        ['idx' => 1, 'type' => 'start', 'name' => '开始', 'params' => []],
                        ['idx' => 2, 'type' => 'ai', 'name' => 'AI 生成摘要', 'params' => ['model' => 'deepseek-chat', 'system_prompt' => '请为以下文本生成一段简洁的摘要，保留关键信息。', 'user_message' => '{content}']],
                        ['idx' => 3, 'type' => 'end', 'name' => '结束', 'params' => []],
                    ],
                    'edges' => [
                        ['from' => 1, 'to' => 2, 'label' => '开始'],
                        ['from' => 2, 'to' => 3, 'label' => '摘要结果'],
                    ],
                ]),
                'params_schema' => json_encode([
                    ['name' => 'content', 'label' => '待摘要文本', 'type' => 'textarea', 'required' => true, 'target' => 'user_message'],
                ]),
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ],
            [
                'name' => '自然语言转 API 查询',
                'alias' => 'nl_to_api',
                'category' => 'common',
                'description' => '用户输入自然语言，AI 理解后调用 API 查询数据',
                'icon' => 'fa fa-search',
                'sort' => 2,
                'trigger_type' => json_encode(['type' => 'manual']),
                'flow_definition' => json_encode([
                    'nodes' => [
                        ['idx' => 1, 'type' => 'start', 'name' => '开始', 'params' => []],
                        ['idx' => 2, 'type' => 'ai', 'name' => 'AI 理解意图', 'params' => ['model' => 'deepseek-chat', 'system_prompt' => '将用户输入转化为 API 参数，输出 JSON 格式。', 'user_message' => '{user_input}']],
                        ['idx' => 3, 'type' => 'api', 'name' => 'API 查询', 'params' => ['url' => '{api_url}', 'method' => 'GET', 'params' => '']],
                        ['idx' => 4, 'type' => 'end', 'name' => '结束', 'params' => []],
                    ],
                    'edges' => [
                        ['from' => 1, 'to' => 2, 'label' => '开始'],
                        ['from' => 2, 'to' => 3, 'label' => '提取的参数'],
                        ['from' => 3, 'to' => 4, 'label' => '查询结果'],
                    ],
                ]),
                'params_schema' => json_encode([
                    ['name' => 'user_input', 'label' => '用户查询', 'type' => 'text', 'required' => true, 'target' => 'user_message'],
                    ['name' => 'api_url', 'label' => 'API 地址', 'type' => 'text', 'required' => true, 'target' => 'url'],
                ]),
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ],
            // 定时采集类
            [
                'name' => '定时采集 → AI 分析',
                'alias' => 'cron_ai_analysis',
                'category' => 'cron',
                'description' => '每天定时采集数据，用 AI 分析后输出报告',
                'icon' => 'fa fa-clock-o',
                'sort' => 10,
                'trigger_type' => json_encode(['type' => 'cron', 'cron' => '0 3 * * *']),
                'flow_definition' => json_encode([
                    'nodes' => [
                        ['idx' => 1, 'type' => 'start', 'name' => '开始', 'params' => []],
                        ['idx' => 2, 'type' => 'api', 'name' => '采集数据', 'params' => ['url' => '{source_url}', 'method' => 'GET', 'params' => '']],
                        ['idx' => 3, 'type' => 'ai', 'name' => 'AI 分析', 'params' => ['model' => 'deepseek-chat', 'system_prompt' => '{analysis_prompt}', 'user_message' => '']],
                        ['idx' => 4, 'type' => 'end', 'name' => '结束', 'params' => []],
                    ],
                    'edges' => [
                        ['from' => 1, 'to' => 2, 'label' => '开始'],
                        ['from' => 2, 'to' => 3, 'label' => '采集数据'],
                        ['from' => 3, 'to' => 4, 'label' => '分析结果'],
                    ],
                ]),
                'params_schema' => json_encode([
                    ['name' => 'source_url', 'label' => '数据源 URL', 'type' => 'text', 'required' => true, 'target' => 'url'],
                    ['name' => 'analysis_prompt', 'label' => 'AI 分析提示词', 'type' => 'textarea', 'required' => true, 'target' => 'system_prompt'],
                ]),
                'status' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ],
        ];

        // 合并行业版 Agent 模板（论坛运营/电商监控/客服流）
        $industryFactory = require __DIR__ . '/Config/industry_templates.php';
        if (is_callable($industryFactory)) {
            $templates = array_merge($templates, $industryFactory($now));
        }

        DB::table($table)->insert($templates);
    }
}
