<?php

namespace App\Apps\Versionsvr;

use App\Apps\Versionsvr\Controllers\PublicApiController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/versionsvr')
            ->namespace('App\Apps\Versionsvr\Controllers')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Versionsvr/Routes/web.php'));

        Route::prefix('api/versionsvr')
            ->namespace('App\Apps\Versionsvr\Controllers')
            ->middleware(['throttle:60,1'])
            ->group(function () {
                Route::get('latest', [PublicApiController::class, 'latest']);
                Route::get('steps', [PublicApiController::class, 'steps']);
                Route::get('download/{from}/to/{to}', [PublicApiController::class, 'download']);
                Route::get('program/{toVersion}', [PublicApiController::class, 'downloadProgram']);
            });
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Versionsvr/Views'),
            'versionsvr'
        );
    }
}
