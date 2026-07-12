<?php

use App\Apps\CmsproPetgarden\Controllers\Home\IndexController;
use Illuminate\Support\Facades\Route;

Route::get('/', [IndexController::class, 'index']);
Route::post('/login', [IndexController::class, 'login']);
Route::get('/register', [IndexController::class, 'showRegister']);
Route::post('/register', [IndexController::class, 'register']);
Route::get('/logout', [IndexController::class, 'logout']);
