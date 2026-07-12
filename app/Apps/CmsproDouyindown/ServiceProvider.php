<?php

namespace App\Apps\CmsproDouyindown;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 抖音下载应用服务提供者
 */
class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproDouyindown/Config/douyindown.php'),
            'apps.cmspro.douyindown'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerCommands();
    }

    /**
     * 注册 Artisan 命令
     */
    protected function registerCommands(): void
    {
        $this->commands([
            \App\Apps\CmsproDouyindown\Commands\DouyindownCrawl::class,
        ]);
    }

    /**
     * 注册路由
     */
    protected function registerRoutes(): void
    {
        // 后台视图路由
        Route::prefix('admin/cmspro/douyindown')
            ->namespace('App\Apps\CmsproDouyindown\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproDouyindown/Routes/admin.php'));

        // 后台API路由
        Route::prefix('api/admin/cmspro/douyindown')
            ->namespace('App\Apps\CmsproDouyindown\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproDouyindown/Routes/admin_api.php'));
    }

    /**
     * 加载视图命名空间
     */
    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproDouyindown/Views'),
            'cmspro.douyindown'
        );
    }
}
