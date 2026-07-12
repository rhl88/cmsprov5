<?php

namespace App\Apps\Unilogin;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use App\Apps\Unilogin\Services\ChannelManager;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ChannelManager::class, function ($app) {
            $manager = new ChannelManager();
            $manager->registerDefaultAdapters();
            return $manager;
        });

        $this->mergeConfigFrom(
            base_path('app/Apps/Unilogin/Config/unilogin.php'),
            'unilogin'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerHooks();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/unilogin')
            ->namespace('App\Apps\Unilogin\Controllers')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Unilogin/Routes/web.php'));

        Route::namespace('App\Apps\Unilogin\Controllers')
            ->middleware(['web'])
            ->group(base_path('app/Apps/Unilogin/Routes/api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Unilogin/Views'),
            'unilogin'
        );
    }

    protected function registerHooks(): void
    {
        $hooks = new Hooks();
        $hooks->register();
    }
}
