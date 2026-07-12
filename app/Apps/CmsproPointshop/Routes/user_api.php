<?php

use App\Apps\CmsproPointshop\Controllers\User\GoodsController;
use App\Apps\CmsproPointshop\Controllers\User\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/goods', [GoodsController::class, 'index']);
Route::get('/goods/{id}', [GoodsController::class, 'show']);
Route::get('/categories', [GoodsController::class, 'categories']);
Route::get('/points-balance', [GoodsController::class, 'pointsBalance']);
Route::get('/cash-balance', [GoodsController::class, 'cashBalance']);
Route::get('/orders', [OrderController::class, 'index']);
Route::get('/orders/{id}', [OrderController::class, 'show']);
Route::post('/exchange', [OrderController::class, 'exchange']);
