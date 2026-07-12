<?php

use App\Apps\Payment\Controllers\Api\ProjectApplyController;
use App\Apps\Payment\Controllers\Api\PayController;
use App\Apps\Payment\Controllers\Api\RefundController;
use App\Apps\Payment\Controllers\Api\NotifyController;
use App\Apps\Payment\Controllers\Api\SettlementController;
use App\Apps\Payment\Middleware\VerifyApiSignature;
use Illuminate\Support\Facades\Route;

Route::post('project/apply', [ProjectApplyController::class, 'apply']);
Route::get('project/status', [ProjectApplyController::class, 'status']);
Route::get('project/credentials', [ProjectApplyController::class, 'credentials']);
Route::get('project/enabled-channels', [ProjectApplyController::class, 'enabledChannels']);

Route::middleware([VerifyApiSignature::class])->group(function () {
    Route::post('pay/create', [PayController::class, 'create']);
    Route::get('pay/query', [PayController::class, 'query']);
    Route::post('pay/close', [PayController::class, 'close']);
    Route::post('refund/create', [RefundController::class, 'create']);
    Route::get('refund/query', [RefundController::class, 'query']);

    Route::get('settlement/balance', [SettlementController::class, 'balance']);
    Route::post('settlement/withdraw', [SettlementController::class, 'withdraw']);
    Route::get('settlement/withdrawals', [SettlementController::class, 'withdrawals']);
    Route::get('settlement/bank-info', [SettlementController::class, 'getBankInfo']);
    Route::post('settlement/bank-info', [SettlementController::class, 'saveBankInfo']);
});

Route::post('notify/{channel}', [NotifyController::class, 'handle']);
