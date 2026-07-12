<?php

use App\Apps\Onlinepay\Controllers\Api\NotifyController;
use App\Apps\Onlinepay\Controllers\Api\PayController;
use App\Apps\Onlinepay\Controllers\Api\RefundController;
use App\Apps\Onlinepay\Middleware\VerifyPaySign;
use Illuminate\Support\Facades\Route;

Route::middleware([VerifyPaySign::class])->group(function () {
    Route::post('pay/create', [PayController::class, 'create']);
    Route::get('pay/query', [PayController::class, 'query']);
    Route::post('pay/close', [PayController::class, 'close']);
    Route::post('refund/create', [RefundController::class, 'create']);
    Route::get('refund/query', [RefundController::class, 'query']);
});

Route::post('notify/{channel}', [NotifyController::class, 'handle']);
