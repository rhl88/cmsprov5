<?php

use App\Apps\Points\Controllers\User\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/transactions', [ViewController::class, 'transactions']);
