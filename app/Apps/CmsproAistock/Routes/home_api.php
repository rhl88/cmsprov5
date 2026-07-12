<?php

/**
 * 前端公开API路由
 */
use App\Apps\CmsproAistock\Controllers\Home\HotTopicController;
use Illuminate\Support\Facades\Route;

Route::get('hot-topics', [HotTopicController::class, 'list']);
