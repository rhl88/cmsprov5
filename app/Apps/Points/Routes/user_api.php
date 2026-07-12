<?php

use App\Apps\Points\Controllers\User\AccountController;
use Illuminate\Support\Facades\Route;

Route::get('/accounts', [AccountController::class, 'index']);
Route::get('/types', [AccountController::class, 'pointsTypes']);
Route::get('/transactions', [AccountController::class, 'transactions']);
