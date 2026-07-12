<?php

use App\Apps\CmsproDiandian\Controllers\Home\GameController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'login']);
Route::get('/game', [GameController::class, 'game']);
