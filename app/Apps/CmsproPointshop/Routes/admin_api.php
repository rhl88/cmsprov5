<?php

use App\Apps\CmsproPointshop\Controllers\Admin\CategoryController;
use App\Apps\CmsproPointshop\Controllers\Admin\GoodsController;
use App\Apps\CmsproPointshop\Controllers\Admin\OrderController;
use App\Apps\CmsproPointshop\Controllers\Admin\VirtualItemController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::prefix('categories')->controller(CategoryController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
        Route::delete('batch-delete', 'batchDelete');
    });

    Route::prefix('goods')->controller(GoodsController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('all', 'index');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
        Route::delete('batch-delete', 'batchDelete');
    });

    Route::prefix('virtual-items')->controller(VirtualItemController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::delete('{id}', 'destroy');
        Route::delete('batch-delete', 'batchDelete');
        Route::post('batch-import', 'batchImport');
    });

    Route::prefix('orders')->controller(OrderController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{id}', 'show');
        Route::put('{id}/complete', 'complete');
        Route::put('{id}/ship', 'ship');
        Route::put('{id}/verify', 'verify');
        Route::put('{id}/cancel', 'cancel');
    });
});
