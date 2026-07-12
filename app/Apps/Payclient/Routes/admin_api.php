<?php

use App\Apps\Payclient\Controllers\Admin\ApplicationController;
use App\Apps\Payclient\Controllers\Api\AdminApiController;
use Illuminate\Support\Facades\Route;

Route::get('/application/status', [ApplicationController::class, 'getStatus']);
Route::post('/application', [ApplicationController::class, 'submit']);
Route::post('/application/refresh', [ApplicationController::class, 'refreshStatus']);
Route::post('/application/sync', [ApplicationController::class, 'syncConfig']);
Route::post('/application/restore', [ApplicationController::class, 'restore']);
Route::post('/config/test', [ApplicationController::class, 'testConnection']);
Route::get('/config', [ApplicationController::class, 'getConfig']);
Route::get('/channels', [ApplicationController::class, 'getEnabledChannels']);
Route::get('/channels/config', [ApplicationController::class, 'getChannelsConfig']);
Route::post('/channels/save', [ApplicationController::class, 'saveChannels']);
Route::get('/orders', [AdminApiController::class, 'orderList']);
Route::post('/orders', [AdminApiController::class, 'orderCreate']);
Route::post('/orders/close', [AdminApiController::class, 'orderClose']);
Route::post('/orders/sync', [AdminApiController::class, 'orderSync']);
Route::post('/orders/{id}/sync', [AdminApiController::class, 'orderSyncById']);
Route::get('/refunds', [AdminApiController::class, 'refundList']);
Route::post('/refunds', [AdminApiController::class, 'refundCreate']);
Route::get('/notifies', [AdminApiController::class, 'notifyList']);
Route::get('/refund-settings', [ApplicationController::class, 'getRefundSettings']);
Route::post('/refund-settings', [ApplicationController::class, 'saveRefundSettings']);

Route::get('/settlement/balance', [App\Apps\Payclient\Controllers\Admin\SettlementController::class, 'balance']);
Route::post('/settlement/withdraw', [App\Apps\Payclient\Controllers\Admin\SettlementController::class, 'withdraw']);
Route::get('/settlement/withdrawals', [App\Apps\Payclient\Controllers\Admin\SettlementController::class, 'withdrawals']);
Route::get('/settlement/bank-info', [App\Apps\Payclient\Controllers\Admin\SettlementController::class, 'getBankInfo']);
Route::post('/settlement/bank-info', [App\Apps\Payclient\Controllers\Admin\SettlementController::class, 'saveBankInfo']);
