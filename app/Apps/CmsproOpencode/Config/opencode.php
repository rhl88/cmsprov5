<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OpenCode 转发代理配置
    |--------------------------------------------------------------------------
    |
    | 对外代理 API 前缀
    */
    'proxy_prefix' => env('OPENCODE_PROXY_PREFIX', 'api/opencode/v1'),

    /*
    | 对外代理 API 密钥（用于外部工具鉴权）
    */
    'proxy_api_key' => env('OPENCODE_PROXY_API_KEY', ''),

    /*
    | 是否启用调用日志
    */
    'log_enabled' => env('OPENCODE_LOG_ENABLED', false),

    /*
    | 是否启用流式诊断日志（记录上游 SSE 格式、usage、错误响应等）
    | 仅用于排查重复请求、格式异常等问题，正常运行时建议关闭
    */
    'debug_enabled' => env('OPENCODE_DEBUG_ENABLED', false),
];
