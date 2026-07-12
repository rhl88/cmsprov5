<?php

use Illuminate\Support\Facades\Route;

// 对外 OpenAI 兼容 API
Route::prefix(config('apps.cmspro.opencode.proxy_prefix', 'api/opencode/v1'))->group(function () {
    Route::post('chat/completions', 'ProxyController@chatCompletions');
    Route::get('models', 'ProxyController@listModels');
    Route::get('/', 'ProxyController@listModels');
});