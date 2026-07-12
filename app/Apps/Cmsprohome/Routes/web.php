<?php

use App\Apps\Cmsprohome\Controllers\AppController;
use App\Apps\Cmsprohome\Controllers\DeveloperController;
use App\Apps\Cmsprohome\Controllers\DownloadController;
use App\Apps\Cmsprohome\Controllers\FriendLinkController;
use App\Apps\Cmsprohome\Controllers\HelpController;
use App\Apps\Cmsprohome\Controllers\HomeController;
use App\Apps\Cmsprohome\Controllers\LicenseController;
use App\Apps\Cmsprohome\Controllers\NewsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);
Route::get('/about', [HomeController::class, 'about']);
Route::get('/news', [NewsController::class, 'index']);
Route::get('/news/{id}', [NewsController::class, 'show']);
Route::get('/license', [LicenseController::class, 'index']);

// 具体路由必须在 apps/{id} 之前定义，避免路由冲突
Route::get('/apps', [AppController::class, 'index']);
Route::get('/my-apps', [AppController::class, 'myApps']);
Route::get('/apps/{id}', [AppController::class, 'show']);

Route::get('/developer/{username}', [DeveloperController::class, 'show']);
Route::get('/download', [DownloadController::class, 'index']);
Route::get('/help', [HelpController::class, 'index']);
Route::get('/help/{id}', [HelpController::class, 'show']);
Route::get('/friendlinks', [FriendLinkController::class, 'index']);
Route::post('/friendlinks/apply', [FriendLinkController::class, 'apply']);
