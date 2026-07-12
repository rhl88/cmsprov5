<?php

namespace App\Apps\CmsproVideoanalysis;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 视频分析应用服务提供者
 */
class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproVideoanalysis/Config/videoanalysis.php'),
            'apps.cmspro.videoanalysis'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    /**
     * 注册路由
     */
    protected function registerRoutes(): void
    {
        // 后台视图路由
        Route::prefix('admin/cmspro/videoanalysis')
            ->namespace('App\Apps\CmsproVideoanalysis\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproVideoanalysis/Routes/admin.php'));

        // 后台API路由
        Route::prefix('api/admin/cmspro/videoanalysis')
            ->namespace('App\Apps\CmsproVideoanalysis\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproVideoanalysis/Routes/admin_api.php'));
    }

    /**
     * 加载视图命名空间
     */
    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproVideoanalysis/Views'),
            'cmspro.videoanalysis'
        );
    }
}
