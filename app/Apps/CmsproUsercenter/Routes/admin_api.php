<?php

use App\Apps\CmsproUsercenter\Controllers\Admin\SettingController;
use App\Apps\CmsproUsercenter\Controllers\Admin\MasterAppController;
use App\Apps\CmsproUsercenter\Controllers\Admin\SyncLogController;
use Illuminate\Support\Facades\Route;

// 站点配置
Route::get('/api/setting', [SettingController::class, 'getSetting']);
Route::put('/api/setting', [SettingController::class, 'updateSetting']);
Route::post('/api/test-connection', [SettingController::class, 'testConnection']);

// 从站管理（主站模式）
Route::get('/api/apps', [MasterAppController::class, 'list']);
Route::post('/api/apps', [MasterAppController::class, 'store']);
Route::get('/api/apps/{id}', [MasterAppController::class, 'show']);
Route::put('/api/apps/{id}', [MasterAppController::class, 'update']);
Route::delete('/api/apps/{id}', [MasterAppController::class, 'destroy']);
Route::post('/api/apps/{id}/reset-secret', [MasterAppController::class, 'resetSecret']);
Route::put('/api/apps/{id}/status', [MasterAppController::class, 'updateStatus']);

// 同步日志
Route::get('/api/sync-logs', [SyncLogController::class, 'list']);
Route::post('/api/sync-logs/{id}/retry', [SyncLogController::class, 'retry']);
Route::post('/api/sync-logs/retry-failed', [SyncLogController::class, 'retryAllFailed']);
