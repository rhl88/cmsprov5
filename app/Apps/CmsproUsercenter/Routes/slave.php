<?php

use App\Apps\CmsproUsercenter\Controllers\Slave\LoginController;
use App\Apps\CmsproUsercenter\Controllers\Slave\CallbackController;
use App\Apps\CmsproUsercenter\Controllers\Slave\SyncReceiverController;
use Illuminate\Support\Facades\Route;

// 登录跳转
Route::get('/login', [LoginController::class, 'login']);

// OAuth回调
Route::get('/callback', [CallbackController::class, 'callback']);

// 接收同步推送
Route::post('/sync', [SyncReceiverController::class, 'receive']);
