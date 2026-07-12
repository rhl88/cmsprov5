<?php

use App\Apps\CmsproDiandian\Controllers\Api\AuthController;
use App\Apps\CmsproDiandian\Controllers\Api\GameStateController;
use App\Apps\CmsproDiandian\Controllers\Api\LevelController;
use App\Apps\CmsproDiandian\Controllers\Api\RankingController;
use App\Apps\CmsproDiandian\Controllers\Api\ShareController;
use App\Apps\CmsproDiandian\Controllers\Api\ConfigController;
use App\Apps\CmsproDiandian\Middleware\GameAuth;
use Illuminate\Support\Facades\Route;

// 无需认证的接口
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/levels', [LevelController::class, 'list']);
Route::get('/ranking', [RankingController::class, 'list']);
Route::post('/share/invite', [ShareController::class, 'invite']);
Route::get('/config', [ConfigController::class, 'get']);
Route::get('/announcement', [ConfigController::class, 'announcement']);
Route::get('/game-intro', [ConfigController::class, 'gameIntro']);

// 需要认证的接口
Route::middleware(GameAuth::class)->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/game/sync', [GameStateController::class, 'sync']);
    Route::get('/game/stars', [GameStateController::class, 'getStars']);
    Route::post('/game/sync-stars', [GameStateController::class, 'syncStars']);
    Route::post('/share/create', [ShareController::class, 'create']);
    Route::get('/share/list', [ShareController::class, 'list']);
});
