<?php

use App\Apps\CmsproWebsite\Controllers\Api\ProductApiController;
use App\Apps\CmsproWebsite\Controllers\Api\ArticleApiController;
use App\Apps\CmsproWebsite\Controllers\Api\MessageApiController;
use App\Apps\CmsproWebsite\Controllers\Api\SettingApiController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductApiController::class, 'index']);
Route::get('/products/{id}', [ProductApiController::class, 'show']);
Route::get('/news', [ArticleApiController::class, 'index']);
Route::get('/news/{id}', [ArticleApiController::class, 'show']);
Route::post('/messages', [MessageApiController::class, 'store']);
Route::get('/settings', [SettingApiController::class, 'index']);
Route::get('/settings/{group}', [SettingApiController::class, 'getGroup']);
