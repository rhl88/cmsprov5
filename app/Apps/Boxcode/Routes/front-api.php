<?php

use App\Apps\Boxcode\Controllers\Front\AppealController;
use App\Apps\Boxcode\Controllers\Front\CategoryController;
use App\Apps\Boxcode\Controllers\Front\DeveloperController;
use App\Apps\Boxcode\Controllers\Front\DownloadController;
use App\Apps\Boxcode\Controllers\Front\FavoriteController;
use App\Apps\Boxcode\Controllers\Front\NotificationController;
use App\Apps\Boxcode\Controllers\Front\PenaltyController;
use App\Apps\Boxcode\Controllers\Front\SoftwareController;
use App\Apps\Boxcode\Controllers\Front\UploadController;
use Illuminate\Support\Facades\Route;

Route::get('/software', [SoftwareController::class, 'list']);
Route::get('/software/{slug}', [SoftwareController::class, 'detail']);
Route::get('/software/{slug}/related', [SoftwareController::class, 'related']);
Route::get('/categories', [CategoryController::class, 'list']);
Route::get('/tags', [SoftwareController::class, 'tags']);
Route::get('/developers', [DeveloperController::class, 'list']);
Route::get('/developers/{slug}', [DeveloperController::class, 'detail']);
Route::get('/filter-options', [SoftwareController::class, 'filterOptions']);
Route::get('/stats', [SoftwareController::class, 'stats']);
Route::post('/download', [DownloadController::class, 'track']);

Route::middleware(['boxcode.auth'])->group(function () {
    Route::get('/favorites', [FavoriteController::class, 'list']);
    Route::get('/notifications', [NotificationController::class, 'list']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::get('/my-software', [SoftwareController::class, 'mySoftwareList']);
    Route::post('/my-software/{id}/delist', [SoftwareController::class, 'delistOwn']);
    Route::post('/software/update/{id}', [SoftwareController::class, 'updateOwn']);
    Route::post('/versions', [SoftwareController::class, 'storeVersion']);
    Route::get('/appeals', [AppealController::class, 'list']);
    Route::post('/appeals', [AppealController::class, 'store']);
    Route::get('/penalties', [PenaltyController::class, 'myList']);

    Route::post('/upload/icon', [UploadController::class, 'uploadIcon']);
    Route::post('/upload/screenshots', [UploadController::class, 'uploadScreenshots']);
    Route::post('/upload/version-file', [UploadController::class, 'uploadVersionFile']);
});
