<?php

use App\Apps\Payclient\Controllers\User\OrderController;
use App\Apps\Payclient\Controllers\User\RechargeController;
use App\Apps\Payclient\Controllers\User\RefundController;
use Illuminate\Support\Facades\Route;

Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{id}', [OrderController::class, 'detail']);
Route::get('/pay', [OrderController::class, 'pay']);
Route::get('/recharge', [RechargeController::class, 'index']);
Route::get('/refunds', [RefundController::class, 'index']);
