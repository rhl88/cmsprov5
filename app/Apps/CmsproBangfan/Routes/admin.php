<?php

use App\Apps\CmsproBangfan\Controllers\Admin\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProjectController::class, 'index']);
Route::get('/create', [ProjectController::class, 'create']);
Route::get('/{id}/edit', [ProjectController::class, 'edit']);
