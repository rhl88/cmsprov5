<?php

use App\Apps\CmsproDouyindown\Controllers\Admin\BloggerController;
use App\Apps\CmsproDouyindown\Controllers\Admin\SettingController;
use App\Apps\CmsproDouyindown\Controllers\Admin\VideoController;

Route::get('/bloggers', [BloggerController::class, 'index']);
Route::get('/videos', [VideoController::class, 'index']);
Route::get('/settings', [SettingController::class, 'index']);
