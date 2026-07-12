<?php

return [
    'base_url' => env('DEEPSEEK2API_BASE_URL', 'https://chat.deepseek.com'),
    'login_endpoint' => '/api/v0/users/login',
    'chat_endpoint' => '/api/v0/chat/completion',
    'models_endpoint' => '/api/v0/models',
    'user_endpoint' => '/api/v0/users/current',
    'timeout' => 60,

    /*
    |--------------------------------------------------------------------------
    | Python 可执行文件路径
    |--------------------------------------------------------------------------
    |
    | PoW 求解器依赖 Python + wasmtime 加载 WASM 文件计算 proof-of-work。
    | 留空则使用系统 PATH 中的 python 命令（默认）。
    | 如果 PHP 进程（如 Octane/FPM）的 PATH 环境变量中找不到 python，
    | 请指定完整的 Python 可执行文件路径。
    |
    */
    'python_path' => env('DEEPSEEK2API_PYTHON_PATH', ''),
];
