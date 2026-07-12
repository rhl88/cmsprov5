<?php

namespace App\Apps\CmsproDeepseek2api;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproDeepseek2api/Config/deepseek2api.php'),
            'apps.cmspro.deepseek2api'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerMigrations();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/deepseek2api')
            ->namespace('App\Apps\CmsproDeepseek2api\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproDeepseek2api/Routes/admin.php'));

        Route::prefix('admin/cmspro/deepseek2api')
            ->namespace('App\Apps\CmsproDeepseek2api\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproDeepseek2api/Routes/admin_api.php'));

        Route::middleware(['api'])
            ->group(base_path('app/Apps/CmsproDeepseek2api/Routes/proxy.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproDeepseek2api/Views'),
            'cmspro.deepseek2api'
        );
    }

    protected function registerMigrations(): void
    {
        $this->loadMigrationsFrom(
            base_path('app/Apps/CmsproDeepseek2api/Migrations')
        );
    }
}