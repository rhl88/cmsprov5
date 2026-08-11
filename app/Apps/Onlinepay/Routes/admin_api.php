<?php

use App\Apps\Onlinepay\Controllers\Admin\DashboardController;
use App\Apps\Onlinepay\Controllers\Admin\OrderController;
use App\Apps\Onlinepay\Controllers\Admin\RefundController;
use App\Apps\Onlinepay\Controllers\Admin\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard/stats', [DashboardController::class, 'stats']);

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'list']);
    Route::get('/{id}', [OrderController::class, 'detail']);
    Route::put('/{id}/close', [OrderController::class, 'close']);
});

Route::prefix('refunds')->group(function () {
    Route::get('/', [RefundController::class, 'list']);
    Route::get('/{id}', [RefundController::class, 'detail']);
    Route::post('/', [RefundController::class, 'store']);
    Route::put('/{id}/approve', [RefundController::class, 'approve']);
    Route::put('/{id}/reject', [RefundController::class, 'reject']);
    Route::put('/{id}/sync', [RefundController::class, 'syncStatus']);
});

Route::prefix('reports')->group(function () {
    Route::get('/daily', [ReportController::class, 'dailyData']);
});

Route::prefix('settings')->group(function () {
    Route::get('/', [\App\Apps\Onlinepay\Controllers\Admin\SettingController::class, 'getSettings']);
    Route::put('/', [\App\Apps\Onlinepay\Controllers\Admin\SettingController::class, 'update']);
    Route::get('/check-ssl', [\App\Apps\Onlinepay\Controllers\Admin\SettingController::class, 'checkSsl']);
    Route::post('/download-ca', [\App\Apps\Onlinepay\Controllers\Admin\SettingController::class, 'downloadCaCert']);
});
