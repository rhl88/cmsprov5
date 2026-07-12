<?php

use App\Apps\Payclient\Controllers\Home\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductController::class, 'index']);
Route::get('/guide', [ProductController::class, 'guide']);
