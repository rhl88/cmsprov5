<?php

namespace App\Apps\Points;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/Points/Config/points.php'),
            'apps.points'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/points')
            ->namespace('App\Apps\Points\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Points/Routes/admin.php'));

        Route::prefix('admin/points')
            ->namespace('App\Apps\Points\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Points/Routes/admin_api.php'));

        Route::prefix('user/points')
            ->namespace('App\Apps\Points\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/Points/Routes/user.php'));

        Route::prefix('api/user/points')
            ->namespace('App\Apps\Points\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/Points/Routes/user_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Points/Views'),
            'points'
        );
    }
}
