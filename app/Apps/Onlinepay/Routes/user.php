<?php

use App\Apps\Onlinepay\Controllers\User\OrderController;
use App\Apps\Onlinepay\Controllers\User\RechargeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OrderController::class, 'index']);

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
});

Route::get('/recharge', [RechargeController::class, 'index']);
