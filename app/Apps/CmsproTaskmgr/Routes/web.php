<?php

use App\Apps\CmsproTaskmgr\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// 视图路由
Route::get('/', [TaskController::class, 'index']);
Route::get('/form', [TaskController::class, 'form']);
Route::get('/logs', [TaskController::class, 'logs']);

// 任务 API
Route::prefix('api')->group(function () {
    Route::get('/tasks', [TaskController::class, 'apiList']);
    Route::get('/tasks/{id}', [TaskController::class, 'apiDetail']);
    Route::post('/tasks', [TaskController::class, 'apiStore']);
    Route::put('/tasks/{id}', [TaskController::class, 'apiUpdate']);
    Route::delete('/tasks/{id}', [TaskController::class, 'apiDelete']);
    Route::post('/tasks/{id}/toggle', [TaskController::class, 'apiToggleStatus']);
    Route::post('/tasks/{id}/execute', [TaskController::class, 'apiExecute']);
    Route::post('/tasks/batch-execute', [TaskController::class, 'apiBatchExecute']);

    // 日志 API
    Route::get('/logs', [TaskController::class, 'apiLogList']);
    Route::get('/logs/{id}', [TaskController::class, 'apiLogDetail']);
    Route::delete('/logs/{id}', [TaskController::class, 'apiLogDelete']);
    Route::delete('/logs/task/{taskId}', [TaskController::class, 'apiLogClear']);

    // 辅助 API
    Route::get('/artisan-commands', [TaskController::class, 'apiArtisanCommands']);
    Route::get('/local-service/check', [TaskController::class, 'apiCheckLocalService']);
    Route::post('/local-service/driver', [TaskController::class, 'apiSwitchDriver']);
});
