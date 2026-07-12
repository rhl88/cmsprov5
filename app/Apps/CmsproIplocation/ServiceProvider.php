<?php

namespace App\Apps\CmsproIplocation;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproIplocation/Config/iplocation.php'),
            'apps.cmspro.iplocation'
        );

        // 注册 IP 归属地服务为单例，供其他应用引用
        $this->app->singleton(Services\IpLocationService::class, function ($app) {
            return new Services\IpLocationService();
        });
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/iplocation')
            ->namespace('App\Apps\CmsproIplocation\Controllers')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproIplocation/Routes/web.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproIplocation/Views'),
            'cmspro.iplocation'
        );
    }
}
