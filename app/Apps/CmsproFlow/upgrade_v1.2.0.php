<?php

/**
 * Flow 应用升级脚本（v1.0.0 → v1.2.0）
 *
 * 新增：
 * - app_cmspro_flow_templates 表（Agent 模板）
 * - app_cmspro_flow_agents 表（AI 创建记录）
 * - app_cmspro_flow_flows.template_id / agent_source / description 字段
 * - ai_model 节点到 node_apps 表
 * - 3 个预置 Agent 模板
 *
 * 在 CmsPro 后台应用管理 → 版本管理 → 升级中执行。
 * 或在代码目录执行：php -r "require 'upgrade.php';"
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$now = now()->format('Y-m-d H:i:s');

echo "=== Flow v1.2.0 升级脚本 ===\n\n";

// 0. 检查 aiproxy 配置是否已读入，未读入则提示
$aiproxyUrl = config('cmspro.flow.aiproxy_base_url', '');
if (empty($aiproxyUrl)) {
    echo "[INFO] AI 配置未设置（可忽略：通过后台 WS 管理页或 .env 配置）\n";
    echo "[INFO] 设置 env: AIPROXY_BASE_URL=http://localhost/v1 AIPROXY_API_KEY=your-key AIPROXY_MODEL=deepseek-chat\n\n";
}

// 1. app_cmspro_flow_templates
if (!Schema::hasTable('app_cmspro_flow_templates')) {
    Schema::create('app_cmspro_flow_templates', function (\Illuminate\Database\Schema\Blueprint $table) {
        $table->bigIncrements('id');
        $table->string('name', 100);
        $table->string('alias', 50)->unique();
        $table->string('category', 50)->default('common');
        $table->text('description')->nullable();
        $table->string('icon', 50)->default('fa fa-cube');
        $table->unsignedTinyInteger('sort')->default(0);
        $table->text('trigger_type')->nullable();
        $table->text('flow_definition');
        $table->text('prompt_hint')->nullable();
        $table->text('params_schema')->nullable();
        $table->unsignedTinyInteger('status')->default(1);
        $table->timestamp('create_time')->nullable();
        $table->timestamp('update_time')->nullable();
        $table->index('category');
        $table->index('status');
    });
    DB::statement("ALTER TABLE `app_cmspro_flow_templates` COMMENT '工作流-Agent模板库'");
    echo "[OK] 创建 app_cmspro_flow_templates 表\n";
} else {
    echo "[SKIP] app_cmspro_flow_templates 表已存在\n";
}

// 2. app_cmspro_flow_agents
if (!Schema::hasTable('app_cmspro_flow_agents')) {
    Schema::create('app_cmspro_flow_agents', function (\Illuminate\Database\Schema\Blueprint $table) {
        $table->bigIncrements('id');
        $table->unsignedBigInteger('user_id')->default(0);
        $table->unsignedBigInteger('flow_id')->default(0);
        $table->unsignedBigInteger('template_id')->default(0);
        $table->string('source', 20)->default('llm');
        $table->text('user_prompt');
        $table->text('llm_response')->nullable();
        $table->text('parsed_definition')->nullable();
        $table->unsignedTinyInteger('status')->default(0);
        $table->text('error_message')->nullable();
        $table->timestamp('create_time')->nullable();
        $table->timestamp('update_time')->nullable();
        $table->index('user_id');
        $table->index('flow_id');
        $table->index('template_id');
        $table->index('source');
        $table->index('status');
    });
    DB::statement("ALTER TABLE `app_cmspro_flow_agents` COMMENT '工作流-AI创建工作流记录'");
    echo "[OK] 创建 app_cmspro_flow_agents 表\n";
} else {
    echo "[SKIP] app_cmspro_flow_agents 表已存在\n";
}

// 3. Flow 表新增字段
if (Schema::hasTable('app_cmspro_flow_flows')) {
    if (!Schema::hasColumn('app_cmspro_flow_flows', 'template_id')) {
        Schema::table('app_cmspro_flow_flows', function ($table) {
            $table->unsignedBigInteger('template_id')->default(0)->after('parent_id');
            $table->string('agent_source', 20)->default('manual')->after('template_id');
            $table->string('description', 500)->nullable()->after('name');
        });
        echo "[OK] 新增 flows.template_id / agent_source / description 字段\n";
    } else {
        echo "[SKIP] flows 已含 Agent 字段\n";
    }
}

// 4. 添加 ai_model 节点
$appTable = 'app_cmspro_flow_node_apps';
if (Schema::hasTable($appTable)) {
    $exists = DB::table($appTable)->where('alias', 'ai_model')->exists();
    if (!$exists) {
        DB::table($appTable)->insert([
            'class_id' => 1,
            'name' => 'AI模型调用',
            'alias' => 'ai_model',
            'config' => json_encode([
                'inputs' => 1,
                'outputs' => 1,
                'fields' => [
                    ['name' => 'model', 'title' => '模型名称', 'type' => 'text', 'value' => 'deepseek-chat'],
                    ['name' => 'system_prompt', 'title' => '系统提示词', 'type' => 'textarea', 'value' => '你是一个有用的AI助手。'],
                    ['name' => 'user_message', 'title' => '用户消息', 'type' => 'textarea'],
                    ['name' => 'temperature', 'title' => '温度', 'type' => 'number', 'value' => 0.7],
                    ['name' => 'max_tokens', 'title' => '最大Token数', 'type' => 'number', 'value' => 4096],
                    ['name' => 'stream', 'title' => '流式输出', 'type' => 'switch', 'value' => false],
                    ['name' => 'timeout', 'title' => '超时秒数', 'type' => 'number', 'value' => 60],
                ],
            ]),
            'port_type' => 'all',
            'handler' => 'AiHandler',
            'status' => 1,
            'sort' => 5,
            'create_time' => $now,
            'update_time' => $now,
        ]);
        echo "[OK] 新增 ai_model 节点\n";
    } else {
        echo "[SKIP] ai_model 节点已存在\n";
    }
}

// 5. 预置 Agent 模板
$templateTable = 'app_cmspro_flow_templates';
if (Schema::hasTable($templateTable)) {
    $count = DB::table($templateTable)->count();
    if ($count === 0) {
        $templates = [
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

        DB::table($templateTable)->insert($templates);
        echo "[OK] 预置 3 个 Agent 模板\n";
    } else {
        echo "[SKIP] 模板表已有数据，跳过预置\n";
    }
}

echo "\n=== 升级完成 ===\n";
