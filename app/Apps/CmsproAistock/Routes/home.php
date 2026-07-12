<?php

/**
 * 前端公开视图路由
 */
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Apps\CmsproAistock\Controllers\Home\HotTopicController::class, 'index']);
