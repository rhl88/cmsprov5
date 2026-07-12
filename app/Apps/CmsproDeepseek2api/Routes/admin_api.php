<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDeepseek2api\Controllers\Admin\ApiController;

Route::get('/api/models', [ApiController::class, 'models']);
Route::get('/api/logs', [ApiController::class, 'logs']);
Route::delete('/api/logs', [ApiController::class, 'clearLogs']);
Route::delete('/api/logs/{id}', [ApiController::class, 'deleteLog']);
Route::get('/api/sessions', [ApiController::class, 'sessions']);
Route::delete('/api/sessions/{id}', [ApiController::class, 'deleteSession']);
Route::post('/api/sessions/batch-delete', [ApiController::class, 'batchDeleteSessions']);
Route::post('/api/test-connection', [ApiController::class, 'testConnection']);
Route::post('/api/refresh-models', [ApiController::class, 'refreshModels']);
Route::post('/api/refresh-token', [ApiController::class, 'refreshToken']);
Route::get('/api/settings', [ApiController::class, 'settings']);
Route::post('/api/settings', [ApiController::class, 'saveSettings']);
