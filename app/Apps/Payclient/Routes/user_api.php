<?php

use App\Apps\Payclient\Controllers\Api\UserApiController;
use App\Apps\Payclient\Controllers\User\RechargeController;
use Illuminate\Support\Facades\Route;

Route::get('/orders', [UserApiController::class, 'orderList']);
Route::get('/orders/{id}', [UserApiController::class, 'orderDetail']);
Route::post('/orders/{id}/refund', [UserApiController::class, 'applyRefund']);
Route::post('/orders', [UserApiController::class, 'orderCreate']);
Route::get('/refunds', [UserApiController::class, 'refundList']);

Route::prefix('recharge')->group(function () {
    Route::get('/channels', [RechargeController::class, 'channels']);
    Route::get('/currency-types', [RechargeController::class, 'currencyTypes']);
    Route::post('/create', [RechargeController::class, 'create']);
    Route::get('/status', [RechargeController::class, 'status']);
});
