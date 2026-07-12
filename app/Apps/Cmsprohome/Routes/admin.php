<?php

use App\Apps\Cmsprohome\Controllers\Admin\LicenseController;
use App\Apps\Cmsprohome\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

// ==================== 页面路由 ====================

// 列表页
Route::get('/license', [ViewController::class, 'licenseIndex']);

// 表单页（新增/编辑）
Route::get('/license/form', [ViewController::class, 'licenseForm']);

// ==================== API 路由 ====================
Route::prefix('api')->group(function () {
    // 列表（分页、搜索、筛选）
    Route::get('/license', [LicenseController::class, 'index']);

    // 新增
    Route::post('/license', [LicenseController::class, 'store']);

    // 详情
    Route::get('/license/{id}', [LicenseController::class, 'show']);

    // 更新
    Route::put('/license/{id}', [LicenseController::class, 'update']);

    // 删除
    Route::delete('/license/{id}', [LicenseController::class, 'destroy']);

    // 单条状态更新
    Route::put('/license/{id}/status', [LicenseController::class, 'updateStatus']);

    // 批量状态更新
    Route::post('/license/batch-status', [LicenseController::class, 'batchUpdateStatus']);
});
