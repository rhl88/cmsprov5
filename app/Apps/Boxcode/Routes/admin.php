<?php

use App\Apps\Boxcode\Controllers\Admin\AppealController;
use App\Apps\Boxcode\Controllers\Admin\CategoryController;
use App\Apps\Boxcode\Controllers\Admin\DeveloperController;
use App\Apps\Boxcode\Controllers\Admin\FilterOptionController;
use App\Apps\Boxcode\Controllers\Admin\NotificationController;
use App\Apps\Boxcode\Controllers\Admin\PenaltyController;
use App\Apps\Boxcode\Controllers\Admin\ReportController;
use App\Apps\Boxcode\Controllers\Admin\ReviewController;
use App\Apps\Boxcode\Controllers\Admin\SoftwareController;
use App\Apps\Boxcode\Controllers\Admin\StatsController;
use App\Apps\Boxcode\Controllers\Admin\TagController;
use App\Apps\Boxcode\Controllers\Admin\VersionController;
use App\Apps\Boxcode\Controllers\Admin\UploadController;
use App\Apps\Boxcode\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/software', [ViewController::class, 'softwareIndex']);
Route::get('/software/form', [ViewController::class, 'softwareForm']);
Route::get('/category', [ViewController::class, 'categoryIndex']);
Route::get('/tag', [ViewController::class, 'tagIndex']);
Route::get('/developer', [ViewController::class, 'developerIndex']);
Route::get('/review', [ViewController::class, 'reviewIndex']);
Route::get('/report', [ViewController::class, 'reportIndex']);
Route::get('/appeal', [ViewController::class, 'appealIndex']);
Route::get('/notification', [ViewController::class, 'notificationIndex']);
Route::get('/filter-option', [ViewController::class, 'filterOptionIndex']);

Route::prefix('api')->group(function () {
    Route::get('/software', [SoftwareController::class, 'index']);
    Route::post('/software', [SoftwareController::class, 'store']);
    Route::get('/software/{id}', [SoftwareController::class, 'show']);
    Route::put('/software/{id}', [SoftwareController::class, 'update']);
    Route::delete('/software/{id}', [SoftwareController::class, 'destroy']);
    Route::put('/software/{id}/review', [SoftwareController::class, 'review']);
    Route::post('/software/batch-review', [SoftwareController::class, 'batchReview']);

    Route::get('/stats', [StatsController::class, 'index']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    Route::get('/tags', [TagController::class, 'index']);
    Route::post('/tags', [TagController::class, 'store']);
    Route::put('/tags/{id}', [TagController::class, 'update']);
    Route::delete('/tags/{id}', [TagController::class, 'destroy']);

    Route::get('/developers', [DeveloperController::class, 'index']);
    Route::post('/developers', [DeveloperController::class, 'store']);
    Route::put('/developers/{id}', [DeveloperController::class, 'update']);
    Route::delete('/developers/{id}', [DeveloperController::class, 'destroy']);
    Route::put('/developers/{id}/review', [DeveloperController::class, 'review']);

    Route::post('/versions', [VersionController::class, 'store']);
    Route::put('/versions/{id}', [VersionController::class, 'update']);
    Route::put('/versions/{id}/delist', [VersionController::class, 'delist']);

    Route::get('/reviews', [ReviewController::class, 'index']);
    Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

    Route::get('/reports', [ReportController::class, 'index']);
    Route::put('/reports/{id}', [ReportController::class, 'update']);

    Route::get('/appeals', [AppealController::class, 'index']);
    Route::put('/appeals/{id}', [AppealController::class, 'update']);

    Route::get('/penalties', [PenaltyController::class, 'index']);
    Route::post('/penalties', [PenaltyController::class, 'store']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications', [NotificationController::class, 'store']);
    Route::put('/notifications/{id}', [NotificationController::class, 'update']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    Route::get('/filter-options', [FilterOptionController::class, 'index']);
    Route::post('/filter-options', [FilterOptionController::class, 'store']);
    Route::put('/filter-options/{id}', [FilterOptionController::class, 'update']);
    Route::delete('/filter-options/{id}', [FilterOptionController::class, 'destroy']);

    Route::post('/upload/icon', [UploadController::class, 'uploadIcon']);
    Route::post('/upload/screenshots', [UploadController::class, 'uploadScreenshots']);
    Route::post('/upload/version-file', [UploadController::class, 'uploadVersionFile']);
});
