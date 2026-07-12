<?php

use App\Apps\CmsproForum\Controllers\User\MyTopicController;
use Illuminate\Support\Facades\Route;

// ========== 页面路由（返回 HTML 视图） ==========

Route::get('/topics', [MyTopicController::class, 'topics']);
Route::get('/replies', [MyTopicController::class, 'replies']);
Route::get('/favorites', [MyTopicController::class, 'favorites']);
Route::get('/follows', [MyTopicController::class, 'follows']);
Route::get('/badges', [MyTopicController::class, 'badges']);

// ========== API 路由（返回 JSON） ==========

Route::prefix('api')->group(function () {

    Route::get('/topics', [MyTopicController::class, 'topicList']);
    Route::delete('/topics/{id}', [MyTopicController::class, 'destroyTopic']);

    Route::get('/replies', [MyTopicController::class, 'replyList']);
    Route::delete('/replies/{id}', [MyTopicController::class, 'destroyReply']);

    Route::get('/favorites', [MyTopicController::class, 'favoriteList']);
    Route::delete('/favorites/{id}', [MyTopicController::class, 'removeFavorite']);

    Route::get('/follows', [MyTopicController::class, 'followList']);
    Route::delete('/follows/{type}/{id}', [MyTopicController::class, 'removeFollow']);

    Route::get('/badges', [MyTopicController::class, 'badgeList']);

});
