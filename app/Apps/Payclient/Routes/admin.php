<?php

use App\Apps\Payclient\Controllers\Admin\ApplicationController;
use App\Apps\Payclient\Controllers\Admin\OrderController;
use App\Apps\Payclient\Controllers\Admin\RefundController;
use App\Apps\Payclient\Controllers\Admin\NotifyController;
use App\Apps\Payclient\Controllers\Admin\SettlementController;
use Illuminate\Support\Facades\Route;

Route::get('/config', [ApplicationController::class, 'index']);
Route::get('/settlement', [SettlementController::class, 'index']);
Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{id}', [OrderController::class, 'detail']);
Route::get('/refunds', [RefundController::class, 'index']);
Route::get('/notifies', [NotifyController::class, 'index']);
