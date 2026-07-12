<?php

use App\Apps\CmsproComment\Controllers\User\CommentController;
use Illuminate\Support\Facades\Route;

// ========== 页面路由 ==========
Route::get('/comments', [CommentController::class, 'index']);

// ========== API 路由 ==========
Route::prefix('api')->group(function () {
    Route::get('/comments', [CommentController::class, 'list']);
    Route::delete('/comments/{id}', [CommentController::class, 'destroy']);
});
