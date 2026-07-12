<?php

use App\Apps\CmsproComment\Controllers\HomeApi\CommentApiController;
use Illuminate\Support\Facades\Route;

// 无需认证的接口
Route::get('/config', [CommentApiController::class, 'config']);
Route::get('/comments', [CommentApiController::class, 'list']);
Route::get('/comments/{id}', [CommentApiController::class, 'show']);

// 需要登录的接口
Route::middleware('auth:web')->group(function () {
    Route::post('/comments', [CommentApiController::class, 'store']);
    Route::put('/comments/{id}', [CommentApiController::class, 'update']);
    Route::delete('/comments/{id}', [CommentApiController::class, 'destroy']);
    Route::post('/comments/{id}/react', [CommentApiController::class, 'toggleReaction']);
    Route::get('/comments/{id}/reacted', [CommentApiController::class, 'isReacted']);
});

// 匿名评论接口（无需登录，但需要验证码等安全措施）
Route::post('/comments/anonymous', [CommentApiController::class, 'anonymousStore']);
