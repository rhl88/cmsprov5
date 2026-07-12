<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDeepseek2api\Controllers\Admin\ViewController;

Route::get('/', [ViewController::class, 'index']);
Route::get('/settings', [ViewController::class, 'settings']);
Route::get('/models', [ViewController::class, 'models']);
Route::get('/logs', [ViewController::class, 'logs']);
Route::get('/sessions', [ViewController::class, 'sessions']);