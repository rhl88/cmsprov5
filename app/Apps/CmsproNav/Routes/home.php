<?php

/**
 * CmsproNav 前台路由
 *
 * 由 ServiceProvider::registerRoutes() 加载，使用 web 中间件。
 * 所有路由命名统一以 nav. 前缀。
 *
 * 路由清单：
 * - GET  /   导航首页（按分类分组展示卡片网格）
 * - GET  theme/{key}.css  自定义风格动态 CSS 输出
 */

use App\Apps\CmsproNav\Controllers\Home\HomeController;
use App\Apps\CmsproNav\Controllers\Home\ThemeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('nav.home');

// 自定义风格动态 CSS 输出
Route::get('theme/{key}.css', [ThemeController::class, 'css'])->name('nav.theme.css');
