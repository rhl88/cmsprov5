<?php

use App\Apps\CmsproBangfan\Controllers\AdminApi\ProjectApiController;
use Illuminate\Support\Facades\Route;

Route::get('/projects', [ProjectApiController::class, 'index']);
Route::post('/projects', [ProjectApiController::class, 'store']);
Route::get('/projects/{id}', [ProjectApiController::class, 'show']);
Route::put('/projects/{id}', [ProjectApiController::class, 'update']);
Route::delete('/projects/{id}', [ProjectApiController::class, 'destroy']);
Route::put('/projects/{id}/featured', [ProjectApiController::class, 'toggleFeatured']);
Route::put('/projects/sort', [ProjectApiController::class, 'updateSort']);
