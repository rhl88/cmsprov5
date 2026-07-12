<?php

use Illuminate\Support\Facades\Route;
use App\Apps\CmsproDeepseek2api\Controllers\Proxy\Deepseek2apiController;

Route::prefix('api/deepseek/v1')->group(function () {
    Route::post('/chat/completions', [Deepseek2apiController::class, 'chatCompletions']);
    Route::get('/models', [Deepseek2apiController::class, 'models']);
    Route::get('/dashboard/billing/usage', [Deepseek2apiController::class, 'billingUsage']);
});