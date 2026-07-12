<?php

namespace App\Apps\Appstore;

use App\Apps\Appstore\Controllers\DeveloperController;
use App\Apps\Appstore\Controllers\MarketApiController;
use App\Apps\Appstore\Controllers\WithdrawalController;
use App\Apps\Appstore\Listeners\HandlePurchasePayment;
use App\Apps\Onlinepay\Events\OrderPaid;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerEventListeners();
    }

    protected function registerEventListeners(): void
    {
        Event::listen(OrderPaid::class, HandlePurchasePayment::class);
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/appstore')
            ->namespace('App\Apps\Appstore\Controllers')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Appstore/Routes/web.php'));

        Route::prefix('api/market')
            ->namespace('App\Apps\Appstore\Controllers')
            ->middleware(['throttle:60,1'])
            ->group(function () {
                Route::get('apps', [MarketApiController::class, 'apps']);
                Route::get('apps/{appId}', [MarketApiController::class, 'appDetail']);
                Route::get('apps/{appId}/versions', [MarketApiController::class, 'versions']);
                Route::post('apps/{appId}/download', [MarketApiController::class, 'download']);
                Route::get('categories', [MarketApiController::class, 'categories']);
            });

        Route::prefix('market')
            ->namespace('App\Apps\Appstore\Controllers')
            ->middleware(['web'])
            ->group(function () {
                Route::get('developer/register', [DeveloperController::class, 'showRegister']);
                Route::post('developer/register', [DeveloperController::class, 'register']);
                Route::get('developer/login', [DeveloperController::class, 'showLogin']);
                Route::post('developer/login', [DeveloperController::class, 'login']);
                Route::post('developer/logout', [DeveloperController::class, 'logout']);
                Route::post('developer/api/change-password', [DeveloperController::class, 'changePassword']);
                Route::get('developer/api/profile', [DeveloperController::class, 'getProfile']);
                Route::put('developer/api/profile', [DeveloperController::class, 'updateProfile']);
                Route::post('developer/api/upload-avatar', [DeveloperController::class, 'uploadAvatar']);
                Route::get('developer/apps', [DeveloperController::class, 'apps']);
                Route::get('developer/api/apps', [DeveloperController::class, 'appList']);
                Route::get('developer/api/apps/{appId}', [DeveloperController::class, 'appShow']);
                Route::put('developer/api/apps/{id}', [DeveloperController::class, 'updateApp']);
                Route::get('developer/api/apps/{appId}/versions', [DeveloperController::class, 'versionList']);
                Route::post('developer/api/versions', [DeveloperController::class, 'versionStore']);
                Route::delete('developer/api/versions/{id}', [DeveloperController::class, 'versionDestroy']);
                Route::put('developer/api/versions/{id}/publish', [DeveloperController::class, 'versionPublish']);
                Route::put('developer/api/versions/{id}/unpublish', [DeveloperController::class, 'versionUnpublish']);
                Route::post('developer/api/versions/{versionId}/upload-package', [DeveloperController::class, 'uploadVersionPackage']);
                Route::get('developer/api/categories', [DeveloperController::class, 'categoryList']);
                Route::put('developer/api/apps/{appId}/offline', [DeveloperController::class, 'offlineApp']);
                Route::put('developer/api/apps/{appId}/online', [DeveloperController::class, 'onlineApp']);
                Route::get('developer/submit', [DeveloperController::class, 'showSubmit']);
                Route::post('developer/submit', [DeveloperController::class, 'submit']);
                Route::get('developer/versions/{appId}', [DeveloperController::class, 'versions']);
                Route::get('developer/apps/form', [DeveloperController::class, 'appForm']);

                // 开发者收入与提现
                Route::get('developer/earnings', [DeveloperController::class, 'earnings']);
                Route::get('developer/withdrawals', [DeveloperController::class, 'withdrawals']);
                Route::get('developer/withdrawal-account', [DeveloperController::class, 'withdrawalAccount']);

                // 开发者收入与提现（API）
                Route::get('developer/api/earnings/summary', [WithdrawalController::class, 'developerSummary']);
                Route::get('developer/api/earnings', [WithdrawalController::class, 'developerEarnings']);
                Route::get('developer/api/withdrawals', [WithdrawalController::class, 'developerWithdrawals']);
                Route::post('developer/api/withdrawals', [WithdrawalController::class, 'developerApply']);
                Route::get('developer/api/withdrawal-account', [WithdrawalController::class, 'getAccount']);
                Route::put('developer/api/withdrawal-account', [WithdrawalController::class, 'updateAccount']);
            });
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Appstore/Views'),
            'appstore'
        );
    }
}
