<?php

use App\Apps\CmsproUsercenter\Controllers\Master\TokenController;
use App\Apps\CmsproUsercenter\Controllers\Master\ResourceController;
use Illuminate\Support\Facades\Route;

// 连接测试（无需认证）
Route::get('/ping', [TokenController::class, 'ping']);

// 令牌端点（无需用户认证，使用client凭证）
Route::post('/token', [TokenController::class, 'token']);

// 资源端点（需Bearer token认证）
Route::middleware('usercenter.token')->group(function () {
    Route::get('/userinfo', [ResourceController::class, 'userinfo']);
    Route::get('/points', [ResourceController::class, 'points']);
    Route::get('/finance', [ResourceController::class, 'finance']);
});
