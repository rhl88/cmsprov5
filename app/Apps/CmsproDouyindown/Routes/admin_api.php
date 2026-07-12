<?php

use App\Apps\CmsproDouyindown\Controllers\Admin\BloggerController;
use App\Apps\CmsproDouyindown\Controllers\Admin\SettingApiController;
use App\Apps\CmsproDouyindown\Controllers\Admin\VideoController;

Route::prefix('bloggers')->group(function () {
    Route::get('/', [BloggerController::class, 'list']);
    Route::post('/', [BloggerController::class, 'store']);
    Route::get('/{id}', [BloggerController::class, 'show']);
    Route::put('/{id}', [BloggerController::class, 'update']);
    Route::delete('/{id}', [BloggerController::class, 'destroy']);
    Route::post('/{id}/crawl', [BloggerController::class, 'crawl']);
});

Route::prefix('videos')->group(function () {
    Route::get('/', [VideoController::class, 'list']);
    Route::get('/{id}', [VideoController::class, 'detail']);
    Route::post('/batch-resolve', [VideoController::class, 'batchResolve']);
    Route::post('/batch-delete', [VideoController::class, 'batchDelete']);
    Route::post('/{id}/resolve', [VideoController::class, 'resolve']);
    Route::post('/{id}/download', [VideoController::class, 'download']);
    Route::post('/{id}/direct-url', [VideoController::class, 'directUrl']);
    Route::delete('/{id}', [VideoController::class, 'destroy']);
});

// 设置
Route::prefix('settings')->group(function () {
    Route::get('/', [SettingApiController::class, 'getSettings']);
    Route::post('/', [SettingApiController::class, 'saveSettings']);
    Route::get('/login-status', [SettingApiController::class, 'getLoginStatus']);
    Route::post('/scan-login', [SettingApiController::class, 'startScanLogin']);
    Route::get('/scan-status', [SettingApiController::class, 'getScanStatus']);
    Route::post('/chrome-login/start', [SettingApiController::class, 'startChromeLogin']);
    Route::post('/chrome-login/save-state', [SettingApiController::class, 'saveChromeLoginState']);
    Route::post('/cookie', [SettingApiController::class, 'setManualCookie']);
    Route::delete('/cookie', [SettingApiController::class, 'clearCookie']);
});
