<?php

use App\Apps\CmsproUsercenter\Controllers\Admin\SettingController;
use App\Apps\CmsproUsercenter\Controllers\Admin\MasterAppController;
use App\Apps\CmsproUsercenter\Controllers\Admin\SyncLogController;
use Illuminate\Support\Facades\Route;

Route::get('/setting', [SettingController::class, 'index']);
Route::get('/apps', [MasterAppController::class, 'index']);
Route::get('/sync-logs', [SyncLogController::class, 'index']);
