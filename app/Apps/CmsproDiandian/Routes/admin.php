<?php

use App\Apps\CmsproDiandian\Controllers\Admin\UserController;
use App\Apps\CmsproDiandian\Controllers\Admin\LevelController;
use App\Apps\CmsproDiandian\Controllers\Admin\ConfigController;
use App\Apps\CmsproDiandian\Controllers\Admin\ShareController;
use App\Apps\CmsproDiandian\Controllers\Admin\AnnouncementController;
use Illuminate\Support\Facades\Route;

// ========== 页面路由（返回 HTML 视图） ==========
Route::get('/', [UserController::class, 'index']);
Route::get('/levels', [LevelController::class, 'index']);
Route::get('/config', [ConfigController::class, 'index']);
Route::get('/shares', [ShareController::class, 'index']);
Route::get('/announcements', [AnnouncementController::class, 'index']);

// ========== API 路由（返回 JSON） ==========
Route::prefix('api')->group(function () {
    // 用户管理
    Route::get('/users', [UserController::class, 'apiList']);
    Route::post('/users', [UserController::class, 'apiStore']);
    Route::get('/users/{id}', [UserController::class, 'apiShow']);
    Route::put('/users/{id}', [UserController::class, 'apiUpdate']);
    Route::delete('/users/{id}', [UserController::class, 'apiDestroy']);

    // 等级管理
    Route::get('/levels', [LevelController::class, 'apiList']);
    Route::post('/levels', [LevelController::class, 'apiStore']);
    Route::put('/levels/{id}', [LevelController::class, 'apiUpdate']);
    Route::delete('/levels/{id}', [LevelController::class, 'apiDestroy']);

    // 游戏配置
    Route::get('/config', [ConfigController::class, 'apiShow']);
    Route::post('/config', [ConfigController::class, 'apiSave']);
    Route::get('/system-status', [ConfigController::class, 'apiSystemStatus']);

    // 分享管理
    Route::get('/shares', [ShareController::class, 'apiList']);
    Route::get('/share-settings', [ShareController::class, 'apiSettings']);
    Route::post('/share-settings', [ShareController::class, 'apiSaveSettings']);

    // 公告管理
    Route::get('/announcement', [AnnouncementController::class, 'apiShow']);
    Route::post('/announcement', [AnnouncementController::class, 'apiSave']);
    Route::get('/game-intro', [AnnouncementController::class, 'apiGameIntro']);
    Route::post('/game-intro', [AnnouncementController::class, 'apiSaveGameIntro']);
});
