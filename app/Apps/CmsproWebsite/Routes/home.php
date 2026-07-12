<?php

use App\Apps\CmsproWebsite\Controllers\Home\HomeController;
use App\Apps\CmsproWebsite\Controllers\Home\AboutController;
use App\Apps\CmsproWebsite\Controllers\Home\ProductController;
use App\Apps\CmsproWebsite\Controllers\Home\NewsController;
use App\Apps\CmsproWebsite\Controllers\Home\ContactController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);
Route::get('/about', [AboutController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);
Route::get('/news', [NewsController::class, 'index']);
Route::get('/news/{id}', [NewsController::class, 'show']);
Route::get('/contact', [ContactController::class, 'index']);
Route::post('/contact', [ContactController::class, 'submit']);
