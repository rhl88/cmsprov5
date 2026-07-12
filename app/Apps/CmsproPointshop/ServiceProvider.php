<?php

namespace App\Apps\CmsproPointshop;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproPointshop/Config/pointshop.php'),
            'apps.cmspro.pointshop'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        // 后台页面路由
        Route::prefix('admin/cmspro/pointshop')
            ->namespace('App\Apps\CmsproPointshop\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproPointshop/Routes/admin.php'));

        // 后台API路由
        Route::prefix('admin/cmspro/pointshop')
            ->namespace('App\Apps\CmsproPointshop\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproPointshop/Routes/admin_api.php'));

        // 用户端页面路由
        Route::prefix('user/cmspro/pointshop')
            ->namespace('App\Apps\CmsproPointshop\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPointshop/Routes/user.php'));

        // 用户端API路由
        Route::prefix('api/user/cmspro/pointshop')
            ->namespace('App\Apps\CmsproPointshop\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproPointshop/Routes/user_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproPointshop/Views'),
            'cmspro.pointshop'
        );
    }
}
