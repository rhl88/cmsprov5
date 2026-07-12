<?php

use App\Apps\Cmsprohome\Controllers\Api\AppApiController;
use App\Apps\Cmsprohome\Controllers\Api\AppDownloadApiController;
use App\Apps\Cmsprohome\Controllers\Api\HelpApiController;
use App\Apps\Cmsprohome\Controllers\Api\LicenseApiController;
use App\Apps\Cmsprohome\Controllers\Api\NewsApiController;
use App\Http\Controllers\Api\MenuController;
use Illuminate\Support\Facades\Route;

Route::get('menus', [MenuController::class, 'homeMenus']);
Route::get('news', [NewsApiController::class, 'index']);
Route::get('news/{id}', [NewsApiController::class, 'show']);
Route::post('license/query', [LicenseApiController::class, 'query'])
    ->middleware(['throttle:10,1']); // 每分钟最多 10 次请求

// 应用下载与购买（必须在 apps/{id} 之前定义，避免路由冲突）
Route::get('apps/my-apps', [AppDownloadApiController::class, 'myApps']);
Route::get('apps/download/check', [AppDownloadApiController::class, 'checkDownload']);
Route::post('apps/{appId}/download', [AppDownloadApiController::class, 'download']);
Route::post('apps/purchase/create', [AppDownloadApiController::class, 'createPurchase']);
Route::get('apps/purchase/status', [AppDownloadApiController::class, 'purchaseStatus']);

Route::get('apps', [AppApiController::class, 'index']);
Route::get('apps/categories', [AppApiController::class, 'categories']);
Route::get('apps/{id}', [AppApiController::class, 'show']);
Route::get('help', [HelpApiController::class, 'index']);
Route::get('help/{id}', [HelpApiController::class, 'show']);
