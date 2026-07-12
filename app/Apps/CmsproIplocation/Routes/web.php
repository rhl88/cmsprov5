<?php

use App\Apps\CmsproIplocation\Controllers\IpLocationController;
use Illuminate\Support\Facades\Route;

// 视图路由
Route::get('/query', [IpLocationController::class, 'query']);
Route::get('/logs', [IpLocationController::class, 'logs']);
Route::get('/database', [IpLocationController::class, 'database']);

// API路由
Route::prefix('api')->group(function () {
    Route::post('/search', [IpLocationController::class, 'apiSearch']);
    Route::get('/logs', [IpLocationController::class, 'apiLogList']);
    Route::post('/logs/delete', [IpLocationController::class, 'apiLogDelete']);
    Route::post('/logs/clear', [IpLocationController::class, 'apiLogClear']);
    Route::get('/check-config', [IpLocationController::class, 'apiCheckConfig']);

    // IP库管理
    Route::get('/db/status', [IpLocationController::class, 'apiDbStatus']);
    Route::post('/db/upload', [IpLocationController::class, 'apiDbUpload']);
    Route::post('/db/download', [IpLocationController::class, 'apiDbDownload']);
    Route::post('/db/delete', [IpLocationController::class, 'apiDbDelete']);
});
