<?php

use App\Apps\Appstore\Controllers\AppstoreController;
use App\Apps\Appstore\Controllers\MarketApiController;
use App\Apps\Appstore\Controllers\PurchaseController;
use App\Apps\Appstore\Controllers\WithdrawalController;
use App\Apps\Appstore\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/apps', [AppstoreController::class, 'appIndex']);
Route::get('/apps/form', [AppstoreController::class, 'appForm']);
Route::get('/categories', [AppstoreController::class, 'categoryIndex']);
Route::get('/versions/{appId}', [AppstoreController::class, 'versionIndex']);
Route::get('/developers', [AppstoreController::class, 'developerIndex']);
Route::get('/withdrawals', [AppstoreController::class, 'withdrawalIndex']);
Route::get('/purchases', [AppstoreController::class, 'purchaseIndex']);

Route::prefix('api')->group(function () {
    Route::get('apps', [AppstoreController::class, 'appList']);
    Route::get('apps/{id}', [AppstoreController::class, 'appShow']);
    Route::post('apps', [AppstoreController::class, 'appStore']);
    Route::put('apps/{id}', [AppstoreController::class, 'appUpdate']);
    Route::delete('apps/{id}', [AppstoreController::class, 'appDestroy']);

    Route::get('apps/{appId}/versions', [AppstoreController::class, 'versionList']);
    Route::post('versions', [AppstoreController::class, 'versionStore']);
    Route::delete('versions/{id}', [AppstoreController::class, 'versionDestroy']);
    Route::put('versions/{id}/publish', [AppstoreController::class, 'versionPublish']);
    Route::put('versions/{id}/unpublish', [AppstoreController::class, 'versionUnpublish']);

    Route::get('categories', [AppstoreController::class, 'categoryList']);
    Route::post('categories', [AppstoreController::class, 'categoryStore']);
    Route::put('categories/{id}', [AppstoreController::class, 'categoryUpdate']);
    Route::delete('categories/{id}', [AppstoreController::class, 'categoryDestroy']);

    Route::get('developers', [AppstoreController::class, 'developerList']);
    Route::get('developers/{id}', [AppstoreController::class, 'developerShow']);
    Route::put('developers/{id}', [AppstoreController::class, 'developerUpdate']);
    Route::put('developers/{id}/reset-password', [AppstoreController::class, 'developerResetPassword']);
    Route::delete('developers/{id}', [AppstoreController::class, 'developerDestroy']);

    // 购买相关
    Route::post('purchase/create', [PurchaseController::class, 'create']);
    Route::get('purchase/status', [PurchaseController::class, 'status']);
    Route::get('purchase/list', [PurchaseController::class, 'list']);
    Route::post('purchase/sync', [PurchaseController::class, 'sync']);

    // 提现审核（管理员）
    Route::get('withdrawals', [WithdrawalController::class, 'adminList']);
    Route::put('withdrawals/{id}/approve', [WithdrawalController::class, 'approve']);
    Route::put('withdrawals/{id}/reject', [WithdrawalController::class, 'reject']);
    Route::put('withdrawals/{id}/transfer', [WithdrawalController::class, 'transfer']);

    // 开发者资金信息（管理员）
    Route::get('developers/{id}/finance', [WithdrawalController::class, 'developerFinance']);
    Route::get('developers/{id}/earnings', [WithdrawalController::class, 'adminDeveloperEarnings']);
    Route::get('developers/{id}/withdrawals', [WithdrawalController::class, 'developerWithdrawalList']);

    // 购买订单（管理员）
    Route::get('purchases', [PurchaseController::class, 'adminList']);

    // 站点身份
    Route::get('site/status', [SiteController::class, 'status']);
    Route::post('site/register', [SiteController::class, 'register']);
    Route::post('site/recover', [SiteController::class, 'recover']);
    Route::post('site/verify', [SiteController::class, 'verify']);
});

Route::post('api/apps/upload-package', [AppstoreController::class, 'uploadPackage']);
Route::post('api/apps/publish', [AppstoreController::class, 'publish']);
Route::put('api/apps/{id}/review', [AppstoreController::class, 'reviewApp']);
Route::post('api/versions/{versionId}/upload-package', [AppstoreController::class, 'uploadVersionPackage']);
