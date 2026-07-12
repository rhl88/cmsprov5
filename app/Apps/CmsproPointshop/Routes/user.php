<?php

use App\Apps\CmsproPointshop\Controllers\User\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/detail', [ViewController::class, 'detail']);
Route::get('/orders', [ViewController::class, 'orders']);
Route::get('/orders/detail', [ViewController::class, 'orderDetail']);
