<?php

use Illuminate\Support\Facades\Route;

// 对外 OpenAI 兼容 API（第三方客户端直接调用）
// 完整路径 = 固定前缀 api/freebuff + 版本号 proxy_prefix（默认 v1）
// 例：/api/freebuff/v1/chat/completions
$prefix = config('apps.cmspro.freebuffproxy.proxy_prefix', 'v1');

Route::prefix($prefix)->group(function () {
    Route::post('chat/completions', 'ProxyController@chatCompletions');
    Route::get('models', 'ProxyController@listModels');
    Route::get('/', 'ProxyController@listModels');
});
