<?php

use App\Apps\CmsproSignin\Controllers\Admin\RecordController;
use App\Apps\CmsproSignin\Controllers\Admin\RewardController;
use App\Apps\CmsproSignin\Controllers\Admin\ExtensionController;
use App\Apps\CmsproSignin\Controllers\Admin\TreasureController;
use App\Apps\CmsproSignin\Controllers\Admin\SlotController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    // 签到记录
    Route::prefix('records')->controller(RecordController::class)->group(function () {
        Route::get('/', 'index');
    });

    // 奖励配置
    Route::prefix('rewards')->controller(RewardController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('all', 'all');
        Route::post('/', 'store');
        Route::get('config', 'getConfig');
        Route::put('config', 'saveConfig');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    // 拓展管理
    Route::prefix('extensions')->controller(ExtensionController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::put('{id}/status', 'updateStatus');
    });

    // 宝箱配置
    Route::prefix('treasures')->controller(TreasureController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('all', 'all');
        Route::post('/', 'store');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    // 老虎机配置
    Route::prefix('slots')->controller(SlotController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('all', 'all');
        Route::post('/', 'store');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });
});
