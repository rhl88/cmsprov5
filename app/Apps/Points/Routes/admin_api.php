<?php

use App\Apps\Points\Controllers\Admin\AccountController;
use App\Apps\Points\Controllers\Admin\PointsTypeController;
use App\Apps\Points\Controllers\Admin\RuleController;
use App\Apps\Points\Controllers\Admin\SourceChannelController;
use App\Apps\Points\Controllers\Admin\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::prefix('types')->controller(PointsTypeController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('rules')->controller(RuleController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::delete('batch-delete', 'batchDestroy');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('accounts')->controller(AccountController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{id}', 'show');
        Route::post('adjust', 'adjust');
    });

    Route::prefix('source-channels')->controller(SourceChannelController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('{id}', 'update');
    });

    Route::prefix('transactions')->controller(TransactionController::class)->group(function () {
        Route::get('/', 'index');
    });
});
