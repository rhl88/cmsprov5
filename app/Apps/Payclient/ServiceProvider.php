<?php

namespace App\Apps\Payclient;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/Payclient/Config/payclient.php'),
            'apps.payclient'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/payclient')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Payclient/Routes/admin.php'));

        Route::prefix('admin/payclient/api')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Payclient/Routes/admin_api.php'));

        Route::prefix('user/payclient')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/Payclient/Routes/user.php'));

        Route::prefix('api/user/payclient')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/Payclient/Routes/user_api.php'));

        Route::prefix('api/payclient')
            ->middleware(['throttle:60,1'])
            ->group(base_path('app/Apps/Payclient/Routes/api.php'));

        Route::prefix('payclient')
            ->middleware(['web'])
            ->group(base_path('app/Apps/Payclient/Routes/home.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Payclient/Views'),
            'payclient'
        );
    }
}
