<?php

use App\Apps\CmsproSignin\Controllers\User\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/records', [ViewController::class, 'records']);
