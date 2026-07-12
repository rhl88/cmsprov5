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

Route::get('dashboard/stats', [DashboardController::class, 'stats']);

Route::prefix('projects')->group(function () {
    Route::get('/', [ProjectController::class, 'list']);
    Route::get('/simple', [ProjectController::class, 'simpleList']);
    Route::get('/enabled-channels', [ProjectController::class, 'enabledChannels']);
    Route::post('/', [ProjectController::class, 'store']);
    Route::put('/{id}', [ProjectController::class, 'update']);
    Route::delete('/{id}', [ProjectController::class, 'destroy']);
    Route::put('/{id}/status', [ProjectController::class, 'updateStatus']);
    Route::post('/{id}/approve', [ProjectController::class, 'approve']);
    Route::post('/{id}/reject', [ProjectController::class, 'reject']);
    Route::post('/{id}/regenerate-key', [ProjectController::class, 'regenerateKey']);
    Route::get('/{id}/apikeys', [ProjectController::class, 'apiKeys']);
    Route::delete('/{id}/apikeys/{keyId}', [ProjectController::class, 'deleteApiKey']);
});

Route::prefix('channels')->group(function () {
    Route::get('/', [ChannelController::class, 'list']);
    Route::get('/simple', [ChannelController::class, 'simpleList']);
    Route::post('/', [ChannelController::class, 'store']);
    Route::put('/{id}', [ChannelController::class, 'update']);
    Route::delete('/{id}', [ChannelController::class, 'destroy']);
    Route::put('/{id}/status', [ChannelController::class, 'updateStatus']);
    Route::get('/{id}/config', [ChannelController::class, 'getConfig']);
    Route::put('/{id}/config', [ChannelController::class, 'saveConfig']);
});

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'list']);
    Route::get('/{id}', [OrderController::class, 'detail']);
    Route::put('/{id}/close', [OrderController::class, 'close']);
    Route::post('/{id}/sync', [OrderController::class, 'sync']);
    Route::get('/{id}/logs', [OrderController::class, 'logs']);
});

Route::prefix('refunds')->group(function () {
    Route::get('/', [RefundController::class, 'list']);
    Route::get('/{id}', [RefundController::class, 'detail']);
    Route::post('/', [RefundController::class, 'store']);
    Route::get('/{id}/logs', [RefundController::class, 'logs']);
});

Route::prefix('routing')->group(function () {
    Route::get('/', [RoutingRuleController::class, 'list']);
    Route::get('/{id}', [RoutingRuleController::class, 'show']);
    Route::post('/', [RoutingRuleController::class, 'store']);
    Route::put('/{id}', [RoutingRuleController::class, 'update']);
    Route::delete('/{id}', [RoutingRuleController::class, 'destroy']);
    Route::put('/{id}/status', [RoutingRuleController::class, 'updateStatus']);
    Route::put('/sort', [RoutingRuleController::class, 'updateSort']);
});

Route::prefix('risk')->group(function () {
    Route::get('rules', [RiskRuleController::class, 'list']);
    Route::post('rules', [RiskRuleController::class, 'store']);
    Route::put('rules/{id}', [RiskRuleController::class, 'update']);
    Route::delete('rules/{id}', [RiskRuleController::class, 'destroy']);
    Route::put('rules/{id}/status', [RiskRuleController::class, 'updateStatus']);
    Route::get('logs', [RiskRuleController::class, 'logs']);
    Route::get('blacklist', [RiskRuleController::class, 'blacklist']);
    Route::post('blacklist', [RiskRuleController::class, 'addBlacklist']);
    Route::delete('blacklist/{id}', [RiskRuleController::class, 'deleteBlacklist']);
});

Route::prefix('reconciliation')->group(function () {
    Route::get('/', [ReconciliationController::class, 'list']);
    Route::post('/create', [ReconciliationController::class, 'create']);
    Route::get('/{id}', [ReconciliationController::class, 'detail']);
    Route::get('/{id}/details', [ReconciliationController::class, 'details']);
    Route::get('/{id}/diffs', [ReconciliationController::class, 'diffs']);
    Route::post('/{id}/reconcile', [ReconciliationController::class, 'reconcile']);
});

Route::prefix('reports')->group(function () {
    Route::get('/daily', [ReportController::class, 'dailyData']);
    Route::get('/channel', [ReportController::class, 'channelData']);
    Route::get('/project', [ReportController::class, 'projectData']);
    Route::get('/export', [ReportController::class, 'export']);
});

Route::prefix('notify')->group(function () {
    Route::get('records', [NotifyController::class, 'list']);
    Route::post('{id}/send', [NotifyController::class, 'send']);
    Route::post('{id}/retry', [NotifyController::class, 'retry']);
    Route::get('templates', [NotifyController::class, 'templates']);
    Route::post('templates', [NotifyController::class, 'storeTemplate']);
    Route::put('templates/{id}', [NotifyController::class, 'updateTemplate']);
    Route::delete('templates/{id}', [NotifyController::class, 'deleteTemplate']);
});

Route::get('dev/projects', [DevCenterController::class, 'projects']);
Route::post('dev/sign', [DevCenterController::class, 'sign']);

Route::prefix('settlement')->group(function () {
    Route::get('withdrawals', [AdminSettlementController::class, 'listWithdrawals']);
    Route::post('withdrawals/{id}/approve', [AdminSettlementController::class, 'approve']);
    Route::post('withdrawals/{id}/reject', [AdminSettlementController::class, 'reject']);
    Route::post('withdrawals/{id}/transfer', [AdminSettlementController::class, 'markTransferred']);
});
