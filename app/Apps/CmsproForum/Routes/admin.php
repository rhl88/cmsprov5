<?php

use App\Apps\CmsproForum\Controllers\Admin\BadgeController;
use App\Apps\CmsproForum\Controllers\Admin\CategoryController;
use App\Apps\CmsproForum\Controllers\Admin\ClassificationController;
use App\Apps\CmsproForum\Controllers\Admin\ReplyController;
use App\Apps\CmsproForum\Controllers\Admin\ReportController;
use App\Apps\CmsproForum\Controllers\Admin\SettingController;
use App\Apps\CmsproForum\Controllers\Admin\StatController;
use App\Apps\CmsproForum\Controllers\Admin\TagController;
use App\Apps\CmsproForum\Controllers\Admin\TopicController;
use Illuminate\Support\Facades\Route;

// ========== 页面路由（返回 HTML 视图） ==========

// 版块管理
Route::get('/categories', [CategoryController::class, 'index'])->name('admin.cmspro.forum.categories');
Route::get('/categories/create', [CategoryController::class, 'create']);
Route::get('/categories/{id}/edit', [CategoryController::class, 'edit']);

// 分类管理（弹窗层）
Route::get('/classifications', [ClassificationController::class, 'index']);

// 帖子管理
Route::get('/topics', [TopicController::class, 'index'])->name('admin.cmspro.forum.topics');

// 回复管理
Route::get('/replies', [ReplyController::class, 'index'])->name('admin.cmspro.forum.replies');

// 举报管理
Route::get('/reports', [ReportController::class, 'index'])->name('admin.cmspro.forum.reports');

// 标签管理
Route::get('/tags', [TagController::class, 'index'])->name('admin.cmspro.forum.tags');
Route::get('/tags/create', [TagController::class, 'create']);
Route::get('/tags/{id}/edit', [TagController::class, 'edit']);

// 勋章管理
Route::get('/badges', [BadgeController::class, 'index'])->name('admin.cmspro.forum.badges');
Route::get('/badges/create', [BadgeController::class, 'create']);
Route::get('/badges/{id}/edit', [BadgeController::class, 'edit']);

// 论坛设置
Route::get('/settings', [SettingController::class, 'index'])->name('admin.cmspro.forum.settings');

// 统计面板
Route::get('/stats', [StatController::class, 'index'])->name('admin.cmspro.forum.stats');

// ========== API 路由（返回 JSON） ==========

Route::prefix('api')->group(function () {

    // 论坛设置
    Route::get('/settings', [SettingController::class, 'getSettings']);
    Route::put('/settings', [SettingController::class, 'update']);

    // 版块管理
    Route::get('/categories', [CategoryController::class, 'list']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::get('/categories/{id}', [CategoryController::class, 'show']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);
    Route::post('/categories/batch-delete', [CategoryController::class, 'batchDelete']);

    // 分类管理
    Route::get('/classifications', [ClassificationController::class, 'list']);
    Route::post('/classifications', [ClassificationController::class, 'store']);
    Route::get('/classifications/{id}', [ClassificationController::class, 'show']);
    Route::put('/classifications/{id}', [ClassificationController::class, 'update']);
    Route::delete('/classifications/{id}', [ClassificationController::class, 'destroy']);
    Route::put('/classifications/{id}/status', [ClassificationController::class, 'toggleStatus']);

    // 帖子管理
    Route::get('/topics', [TopicController::class, 'list']);
    Route::get('/topics/{id}', [TopicController::class, 'show']);
    Route::put('/topics/{id}', [TopicController::class, 'update']);
    Route::put('/topics/{id}/audit', [TopicController::class, 'audit']);
    Route::put('/topics/{id}/top', [TopicController::class, 'toggleTop']);
    Route::put('/topics/{id}/essence', [TopicController::class, 'toggleEssence']);
    Route::put('/topics/{id}/close', [TopicController::class, 'toggleClose']);
    Route::delete('/topics/{id}', [TopicController::class, 'destroy']);
    Route::post('/topics/batch-delete', [TopicController::class, 'batchDelete']);

    // 回复管理
    Route::get('/replies', [ReplyController::class, 'list']);
    Route::post('/replies/batch-delete', [ReplyController::class, 'batchDelete']);
    Route::put('/replies/{id}/audit', [ReplyController::class, 'audit']);
    Route::delete('/replies/{id}', [ReplyController::class, 'destroy']);

    // 举报管理
    Route::get('/reports', [ReportController::class, 'list']);
    Route::put('/reports/{id}/handle', [ReportController::class, 'handle']);

    // 标签管理
    Route::get('/tags', [TagController::class, 'list']);
    Route::post('/tags', [TagController::class, 'store']);
    Route::get('/tags/{id}', [TagController::class, 'show']);
    Route::put('/tags/{id}', [TagController::class, 'update']);
    Route::delete('/tags/{id}', [TagController::class, 'destroy']);
    Route::post('/tags/batch-delete', [TagController::class, 'batchDelete']);

    // 勋章管理
    Route::get('/badges', [BadgeController::class, 'list']);
    Route::post('/badges', [BadgeController::class, 'store']);
    Route::post('/badges/batch-delete', [BadgeController::class, 'batchDelete']);
    Route::get('/badges/{id}', [BadgeController::class, 'show']);
    Route::put('/badges/{id}', [BadgeController::class, 'update']);
    Route::delete('/badges/{id}', [BadgeController::class, 'destroy']);
    Route::post('/badges/grant', [BadgeController::class, 'grant']);
    Route::post('/badges/revoke', [BadgeController::class, 'revoke']);

    // 统计面板
    Route::get('/stats', [StatController::class, 'overview']);
    Route::get('/stats/trend', [StatController::class, 'trend']);

});
