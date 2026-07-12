<?php

use App\Apps\CmsproComment\Controllers\Admin\CommentController;
use App\Apps\CmsproComment\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// ========== 页面路由 ==========
Route::get('/comments', [CommentController::class, 'index']);
Route::get('/settings', [SettingController::class, 'index']);

// ========== API 路由 ==========
Route::prefix('api')->group(function () {
    // 评论管理
    Route::get('/comments', [CommentController::class, 'list']);
    Route::get('/comments/{id}', [CommentController::class, 'show']);
    Route::put('/comments/{id}/audit', [CommentController::class, 'audit']);
    Route::put('/comments/{id}/top', [CommentController::class, 'toggleTop']);
    Route::put('/comments/{id}/pinned', [CommentController::class, 'togglePinned']);
    Route::delete('/comments/{id}', [CommentController::class, 'destroy']);
    Route::post('/comments/batch-delete', [CommentController::class, 'batchDelete']);

    // 设置
    Route::get('/settings', [SettingController::class, 'getSettings']);
    Route::put('/settings', [SettingController::class, 'update']);
});
