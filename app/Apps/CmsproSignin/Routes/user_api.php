<?php

use App\Apps\CmsproSignin\Controllers\User\SignInController;
use Illuminate\Support\Facades\Route;

// 签到操作
Route::post('/do', [SignInController::class, 'signIn']);

// 签到状态
Route::get('/status', [SignInController::class, 'status']);

// 当月签到记录
Route::get('/monthly', [SignInController::class, 'monthly']);

// 奖励配置（用户端只读）
Route::get('/rewards', [SignInController::class, 'rewards']);

// 老虎机图案配置（用户端只读）
Route::get('/slots', [SignInController::class, 'slots']);
