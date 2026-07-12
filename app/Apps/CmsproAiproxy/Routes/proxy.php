<?php

use App\Apps\CmsproAiproxy\Controllers\Proxy\AiproxyController;
use App\Apps\CmsproAiproxy\Controllers\Proxy\AnthropicProxyController;
use App\Apps\CmsproAiproxy\Controllers\Proxy\GeminiProxyController;
use Illuminate\Support\Facades\Route;

// OpenAI Compatible 入口
Route::prefix('api/v1')->group(function () {
    Route::get('/', [AiproxyController::class, 'models']);
    Route::post('chat/completions', [AiproxyController::class, 'chatCompletions']);
    Route::get('models', [AiproxyController::class, 'models']);
    Route::get('dashboard/billing/usage', [AiproxyController::class, 'billingUsage']);
});

// Gemini 入口
Route::prefix('api/gemini/v1beta')->group(function () {
    Route::post('models/{model}:generateContent', [GeminiProxyController::class, 'generateContent']);
    Route::post('models/{model}:streamGenerateContent', [GeminiProxyController::class, 'generateContent']);
});

// Anthropic 入口
Route::prefix('api/anthropic/v1')->group(function () {
    Route::post('messages', [AnthropicProxyController::class, 'messages']);
});
