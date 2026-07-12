<?php

use App\Apps\CmsproWebsite\Controllers\Admin\ViewController;
use App\Apps\CmsproWebsite\Controllers\Admin\MessageApiController;
use App\Apps\CmsproWebsite\Controllers\Admin\SettingApiController;
use Illuminate\Support\Facades\Route;

// 页面视图路由
Route::get('/messages', [ViewController::class, 'messageIndex']);
Route::get('/settings', [ViewController::class, 'settingIndex']);

// 留言API
Route::get('/api/messages', [MessageApiController::class, 'index']);
Route::get('/api/messages/{id}', [MessageApiController::class, 'show']);
Route::put('/api/messages/{id}/read', [MessageApiController::class, 'markRead']);
Route::put('/api/messages/{id}/process', [MessageApiController::class, 'markProcessed']);
Route::delete('/api/messages/{id}', [MessageApiController::class, 'destroy']);
Route::post('/api/messages/batch-read', [MessageApiController::class, 'batchMarkRead']);

// 设置API
Route::get('/api/settings', [SettingApiController::class, 'index']);
Route::get('/api/settings/{group}', [SettingApiController::class, 'getGroup']);
Route::put('/api/settings/{group}', [SettingApiController::class, 'saveGroup']);
Route::get('/api/categories', [SettingApiController::class, 'categories']);
