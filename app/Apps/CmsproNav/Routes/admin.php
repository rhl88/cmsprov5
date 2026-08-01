<?php

/**
 * CmsproNav 后台路由
 *
 * 由 ServiceProvider::registerRoutes() 加载，统一前缀 /admin/cmspro/nav，
 * 使用 web + auth:admin + permission:admin 中间件。
 *
 * 路由清单：
 * - 分类管理：GET /categories（列表页）、GET/POST /categories/api（API）
 * - 链接管理：GET /links（列表页）、GET/POST /links/api（API）
 * - 风格管理：GET /themes（列表页）、GET /themes/form（表单页）、GET/POST/PUT/DELETE /themes/api（API）
 * - 设置：GET/POST /settings
 */

use App\Apps\CmsproNav\Controllers\Admin\CategoryController;
use App\Apps\CmsproNav\Controllers\Admin\LinkController;
use App\Apps\CmsproNav\Controllers\Admin\SettingController;
use App\Apps\CmsproNav\Controllers\Admin\ThemeController;
use Illuminate\Support\Facades\Route;

// 分类管理
Route::get('categories', [CategoryController::class, 'index'])->name('nav.admin.categories.index');
Route::get('categories/form', [CategoryController::class, 'form'])->name('nav.admin.categories.form');
Route::prefix('categories/api')->group(function () {
    Route::get('list', [CategoryController::class, 'list'])->name('nav.admin.categories.list');
    Route::get('{id}', [CategoryController::class, 'show'])->where('id', '[0-9]+')->name('nav.admin.categories.show');
    Route::post('store', [CategoryController::class, 'store'])->name('nav.admin.categories.store');
    Route::put('update/{id}', [CategoryController::class, 'update'])->where('id', '[0-9]+')->name('nav.admin.categories.update');
    Route::delete('destroy/{id}', [CategoryController::class, 'destroy'])->where('id', '[0-9]+')->name('nav.admin.categories.destroy');
});

// 链接管理
Route::get('links', [LinkController::class, 'index'])->name('nav.admin.links.index');
Route::get('links/form', [LinkController::class, 'form'])->name('nav.admin.links.form');
Route::prefix('links/api')->group(function () {
    Route::get('list', [LinkController::class, 'list'])->name('nav.admin.links.list');
    Route::get('{id}', [LinkController::class, 'show'])->where('id', '[0-9]+')->name('nav.admin.links.show');
    Route::post('store', [LinkController::class, 'store'])->name('nav.admin.links.store');
    Route::put('update/{id}', [LinkController::class, 'update'])->where('id', '[0-9]+')->name('nav.admin.links.update');
    Route::delete('destroy/{id}', [LinkController::class, 'destroy'])->where('id', '[0-9]+')->name('nav.admin.links.destroy');
});

// 风格管理
Route::get('themes', [ThemeController::class, 'index'])->name('nav.admin.themes.index');
Route::get('themes/form', [ThemeController::class, 'form'])->name('nav.admin.themes.form');
Route::prefix('themes/api')->group(function () {
    Route::get('base-variables', [ThemeController::class, 'baseVariables'])->name('nav.admin.themes.baseVariables');
    Route::post('store', [ThemeController::class, 'store'])->name('nav.admin.themes.store');
    Route::put('update/{id}', [ThemeController::class, 'update'])->where('id', '[0-9]+')->name('nav.admin.themes.update');
    Route::delete('destroy/{id}', [ThemeController::class, 'destroy'])->where('id', '[0-9]+')->name('nav.admin.themes.destroy');
    Route::post('apply', [ThemeController::class, 'apply'])->name('nav.admin.themes.apply');
});

// 设置
Route::get('settings', [SettingController::class, 'index'])->name('nav.admin.settings');
Route::post('settings', [SettingController::class, 'save']);
