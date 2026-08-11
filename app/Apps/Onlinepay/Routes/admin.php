<?php

use App\Apps\Onlinepay\Controllers\Admin\DashboardController;
use App\Apps\Onlinepay\Controllers\Admin\OrderController;
use App\Apps\Onlinepay\Controllers\Admin\RefundController;
use App\Apps\Onlinepay\Controllers\Admin\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index']);

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
    Route::get('/{id}', [OrderController::class, 'show']);
});

Route::prefix('refunds')->group(function () {
    Route::get('/', [RefundController::class, 'index']);
    Route::get('/{id}', [RefundController::class, 'show']);
});

Route::prefix('reports')->group(function () {
    Route::get('/daily', [ReportController::class, 'daily']);
});

Route::get('/settings', [\App\Apps\Onlinepay\Controllers\Admin\SettingController::class, 'index']);
