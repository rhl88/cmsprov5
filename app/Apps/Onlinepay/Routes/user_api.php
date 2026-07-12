<?php

use App\Apps\Onlinepay\Controllers\User\OrderController;
use App\Apps\Onlinepay\Controllers\User\RechargeController;
use Illuminate\Support\Facades\Route;

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'list']);
    Route::get('/{id}', [OrderController::class, 'show']);
    Route::post('/{id}/refund', [OrderController::class, 'refund']);
});

Route::prefix('recharge')->group(function () {
    Route::get('/check', [RechargeController::class, 'checkDependency']);
    Route::get('/channels', [RechargeController::class, 'channels']);
    Route::post('/create', [RechargeController::class, 'create']);
    Route::get('/status', [RechargeController::class, 'status']);
});
