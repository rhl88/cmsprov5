<?php

namespace App\Apps\CmsproSignin;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproSignin/Config/signin.php'),
            'apps.cmspro.signin'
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
        Route::prefix('admin/cmspro/signin')
            ->namespace('App\Apps\CmsproSignin\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproSignin/Routes/admin.php'));

        // 后台API路由
        Route::prefix('admin/cmspro/signin')
            ->namespace('App\Apps\CmsproSignin\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproSignin/Routes/admin_api.php'));

        // 用户端页面路由
        Route::prefix('user/cmspro/signin')
            ->namespace('App\Apps\CmsproSignin\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproSignin/Routes/user.php'));

        // 用户端API路由
        Route::prefix('api/user/cmspro/signin')
            ->namespace('App\Apps\CmsproSignin\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproSignin/Routes/user_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproSignin/Views'),
            'cmspro.signin'
        );
    }
}
