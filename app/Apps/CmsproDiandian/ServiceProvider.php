<?php

namespace App\Apps\CmsproDiandian;

use App\Apps\CmsproDiandian\Middleware\GameAuth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproDiandian/Config/diandian.php'),
            'apps.cmspro.diandian'
        );

        // 注册中间件别名
        $this->app['router']->aliasMiddleware('game.auth', GameAuth::class);
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        // 后台管理路由
        Route::prefix('admin/cmspro/diandian')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproDiandian/Routes/admin.php'));

        // 游戏端页面路由
        Route::prefix('diandian')
            ->middleware(['web'])
            ->group(base_path('app/Apps/CmsproDiandian/Routes/home.php'));

        // 游戏 API 路由
        Route::prefix('api/diandian')
            ->middleware(['throttle:60,1'])
            ->group(base_path('app/Apps/CmsproDiandian/Routes/game_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproDiandian/Views'),
            'cmspro.diandian'
        );
    }
}
