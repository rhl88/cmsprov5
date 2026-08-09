<?php

return [
    'proxy_prefix' => env('FREEBUFFPROXY_PROXY_PREFIX', 'v1'),
    'proxy_api_key' => env('FREEBUFFPROXY_PROXY_API_KEY', ''),
    'api_base' => env('FREEBUFFPROXY_API_BASE', 'https://www.codebuff.com'),
    'default_model' => env('FREEBUFFPROXY_DEFAULT_MODEL', 'deepseek/deepseek-v4-flash'),
    'default_agent_id' => env('FREEBUFFPROXY_DEFAULT_AGENT_ID', 'base-chat'),
    // 请求 user-agent（模拟 codebuff 客户端）
    'user_agent' => env('FREEBUFFPROXY_USER_AGENT', 'ai-sdk/openai-compatible/1.0/codebuff'),
    'request_timeout' => env('FREEBUFFPROXY_REQUEST_TIMEOUT', 0),
    'read_timeout' => env('FREEBUFFPROXY_READ_TIMEOUT', 600),
    'connect_timeout' => env('FREEBUFFPROXY_CONNECT_TIMEOUT', 10),
    'slot_rotate_hours' => env('FREEBUFFPROXY_SLOT_ROTATE_HOURS', 1),
    'max_account_retries' => env('FREEBUFFPROXY_MAX_ACCOUNT_RETRIES', 3),
    'log_enabled' => env('FREEBUFFPROXY_LOG_ENABLED', true),
    'debug_enabled' => env('FREEBUFFPROXY_DEBUG_ENABLED', false),
];
