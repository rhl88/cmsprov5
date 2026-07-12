<?php

return [
    // WebSocket 服务设置
    'ws_host' => env('FLOW_WS_HOST', '0.0.0.0'),
    'ws_port' => env('FLOW_WS_PORT', 8000),
    'ws_process_count' => env('FLOW_WS_PROCESS_COUNT', 1),

    // 在线执行设置
    'node_timeout' => env('FLOW_NODE_TIMEOUT', 60),
    'flow_timeout' => env('FLOW_FLOW_TIMEOUT', 600),
    'max_concurrent' => env('FLOW_MAX_CONCURRENT', 5),
    'flow_max_iterations' => env('FLOW_MAX_ITERATIONS', 100),

    // AI 代理（Aiproxy）接入设置
    'aiproxy_base_url' => env('AIPROXY_BASE_URL', 'http://localhost/v1'),
    'aiproxy_api_key' => env('AIPROXY_API_KEY', ''),
    'aiproxy_model' => env('AIPROXY_MODEL', 'deepseek-chat'),

    // Agent Runtime 护栏设置
    'agent_max_steps' => env('FLOW_AGENT_MAX_STEPS', 10),
    'agent_token_budget' => env('FLOW_AGENT_TOKEN_BUDGET', 50000),
    'agent_step_timeout' => env('FLOW_AGENT_STEP_TIMEOUT', 60),
    'agent_max_duration' => env('FLOW_AGENT_MAX_DURATION', 300),
    'agent_loop_repeat_limit' => env('FLOW_AGENT_LOOP_REPEAT_LIMIT', 3),

    // Agent 会话记忆设置
    'agent_memory_limit' => env('FLOW_AGENT_MEMORY_LIMIT', 20),
    'agent_memory_content_max' => env('FLOW_AGENT_MEMORY_CONTENT_MAX', 4000),

    // HTTP 节点安全设置（防 SSRF）
    'http_blocked_hosts' => ['127.0.0.1', 'localhost', '0.0.0.0', '169.254.', '10.', '172.16.', '172.17.', '172.18.', '172.19.', '172.20.', '172.21.', '172.22.', '172.23.', '172.24.', '172.25.', '172.26.', '172.27.', '172.28.', '172.29.', '172.30.', '172.31.', '192.168.'],

    // 数据库节点安全设置
    'db_blocked_keywords' => ['DROP', 'ALTER', 'TRUNCATE', 'GRANT', 'REVOKE', 'CREATE USER', 'DELETE FROM mysql'],
];
