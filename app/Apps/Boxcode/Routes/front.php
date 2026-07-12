<?php

use App\Apps\Boxcode\Controllers\Front\AppealController;
use App\Apps\Boxcode\Controllers\Front\CategoryController;
use App\Apps\Boxcode\Controllers\Front\DeveloperController;
use App\Apps\Boxcode\Controllers\Front\DownloadController;
use App\Apps\Boxcode\Controllers\Front\FavoriteController;
use App\Apps\Boxcode\Controllers\Front\NotificationController;
use App\Apps\Boxcode\Controllers\Front\ReportController;
use App\Apps\Boxcode\Controllers\Front\ReviewController;
use App\Apps\Boxcode\Controllers\Front\SearchController;
use App\Apps\Boxcode\Controllers\Front\SoftwareController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SoftwareController::class, 'index']);
Route::get('/search', [SearchController::class, 'index']);
Route::get('/software/{slug}', [SoftwareController::class, 'show']);
Route::get('/category/{slug}', [CategoryController::class, 'show']);
Route::get('/developer/{slug}', [DeveloperController::class, 'show']);
Route::get('/tag/{slug}', [SoftwareController::class, 'tag']);

Route::middleware(['boxcode.auth'])->group(function () {
    Route::post('/reviews', [ReviewController::class, 'store']);
    Route::post('/favorites', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{softwareId}', [FavoriteController::class, 'destroy']);
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/reports', [ReportController::class, 'store']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/software/submit', [SoftwareController::class, 'submit']);
    Route::post('/software/update/{id}', [SoftwareController::class, 'updateOwn']);
    Route::post('/software/{id}/delist', [SoftwareController::class, 'delistOwn']);
    Route::post('/developer-apply', [DeveloperController::class, 'apply']);
    Route::get('/submit', [SoftwareController::class, 'submitPage']);
    Route::get('/developer-apply', [DeveloperController::class, 'applyPage']);
    Route::get('/my-software', [SoftwareController::class, 'mySoftware']);
    Route::get('/appeals', [AppealController::class, 'index']);
});
