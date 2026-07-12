<?php

use App\Apps\CmsproForum\Controllers\HomeApi\AdminApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\ClassificationApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\FavoriteApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\FollowApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\LikeApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\ReplyApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\ReportApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\TagApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\TopicApiController;
use App\Apps\CmsproForum\Controllers\HomeApi\UploadApiController;
use Illuminate\Support\Facades\Route;

// 需要登录的接口
Route::middleware('auth:web')->group(function () {
    Route::post('/topics/{id}/replies', [ReplyApiController::class, 'store']);
    Route::put('/replies/{id}', [ReplyApiController::class, 'update']);
    Route::delete('/replies/{id}', [ReplyApiController::class, 'destroy']);
    Route::post('/topics/{id}/like', [LikeApiController::class, 'toggleTopic']);
    Route::post('/replies/{id}/like', [LikeApiController::class, 'toggleReply']);
    Route::post('/topics/{id}/favorite', [FavoriteApiController::class, 'toggle']);
    Route::post('/follow/{type}/{id}', [FollowApiController::class, 'toggle']);
    Route::post('/topics/{id}/best-reply/{replyId}', [TopicApiController::class, 'acceptBestReply']);
    Route::post('/report', [ReportApiController::class, 'store']);
    Route::post('/upload/image', [UploadApiController::class, 'uploadImage']);
});

// 版块分类查询（发帖时动态加载，无需登录）
Route::get('/classifications', [ClassificationApiController::class, 'list']);

// 标签搜索（发帖时自动补全，无需登录）
Route::get('/tags/search', [TagApiController::class, 'search']);

// 楼中楼分页（无需登录）
Route::get('/replies/{id}/children', [ReplyApiController::class, 'children']);

// 前台管理员操作路由
Route::middleware('auth:web')->group(function () {
    // 帖子管理
    Route::delete('/admin/topics/{id}', [AdminApiController::class, 'deleteTopic']);
    Route::post('/admin/topics/{id}/move', [AdminApiController::class, 'moveTopic']);
    Route::post('/admin/topics/{id}/close', [AdminApiController::class, 'toggleClose']);
    Route::post('/admin/topics/{id}/top', [AdminApiController::class, 'toggleTop']);
    Route::post('/admin/topics/{id}/essence', [AdminApiController::class, 'toggleEssence']);
    Route::post('/admin/topics/{id}/hide', [AdminApiController::class, 'toggleHidden']);
    // 用户管理
    Route::post('/admin/users/{id}/ban', [AdminApiController::class, 'banUser']);
    Route::post('/admin/users/{id}/unban', [AdminApiController::class, 'unbanUser']);
    Route::get('/admin/users/{id}/ban-info', [AdminApiController::class, 'getUserBanInfo']);
});
