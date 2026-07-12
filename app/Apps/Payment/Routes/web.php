<?php

use App\Apps\Payment\Controllers\Admin\DashboardController;
use App\Apps\Payment\Controllers\Admin\ProjectController;
use App\Apps\Payment\Controllers\Admin\ChannelController;
use App\Apps\Payment\Controllers\Admin\OrderController;
use App\Apps\Payment\Controllers\Admin\RefundController;
use App\Apps\Payment\Controllers\Admin\RoutingRuleController;
use App\Apps\Payment\Controllers\Admin\RiskRuleController;
use App\Apps\Payment\Controllers\Admin\ReconciliationController;
use App\Apps\Payment\Controllers\Admin\ReportController;
use App\Apps\Payment\Controllers\Admin\NotifyController;
use App\Apps\Payment\Controllers\Admin\DevCenterController;
use App\Apps\Payment\Controllers\Admin\SettlementController as AdminSettlementController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index']);

Route::prefix('projects')->group(function () {
    Route::get('/', [ProjectController::class, 'index']);
    Route::get('/form', [ProjectController::class, 'form']);
});

Route::prefix('channels')->group(function () {
    Route::get('/', [ChannelController::class, 'index']);
    Route::get('/form', [ChannelController::class, 'form']);
});

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
    Route::get('/{id}', [OrderController::class, 'show']);
});

Route::prefix('refunds')->group(function () {
    Route::get('/', [RefundController::class, 'index']);
    Route::get('/{id}', [RefundController::class, 'show']);
});

Route::prefix('routing')->group(function () {
    Route::get('/', [RoutingRuleController::class, 'index']);
    Route::get('/form', [RoutingRuleController::class, 'form']);
});

Route::prefix('risk/rules')->group(function () {
    Route::get('/', [RiskRuleController::class, 'index']);
});

Route::prefix('reconciliation')->group(function () {
    Route::get('/', [ReconciliationController::class, 'index']);
    Route::get('/{id}', [ReconciliationController::class, 'show']);
});

Route::prefix('reports')->group(function () {
    Route::get('/daily', [ReportController::class, 'daily']);
    Route::get('/channel', [ReportController::class, 'channel']);
    Route::get('/project', [ReportController::class, 'project']);
});

Route::prefix('notify')->group(function () {
    Route::get('/records', [NotifyController::class, 'index']);
});

Route::get('/devcenter', [DevCenterController::class, 'index']);

Route::get('/settlement', [AdminSettlementController::class, 'index']);
