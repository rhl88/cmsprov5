<?php

namespace App\Apps\CmsproComment;

use App\Services\HookManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproComment/Config/comment.php'),
            'apps.cmspro.comment'
        );

        // 加载应用级辅助函数
        require_once base_path('app/Apps/CmsproComment/helpers.php');
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerHooks();
    }

    protected function registerRoutes(): void
    {
        // 后台管理路由
        Route::prefix('admin/cmspro/comment')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproComment/Routes/admin.php'));

        // 用户端路由
        Route::prefix('user/cmspro/comment')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproComment/Routes/user.php'));

        // 前端路由（根据配置动态注册）
        $this->registerHomeRoutes();
    }

    protected function registerHomeRoutes(): void
    {
        Route::prefix('api/comment')
            ->middleware(['web', 'throttle:60,1'])
            ->namespace('App\Apps\CmsproComment\Controllers\HomeApi')
            ->group(base_path('app/Apps/CmsproComment/Routes/home-api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproComment/Views'),
            'cmspro.comment'
        );
    }

    protected function registerHooks(): void
    {
        try {
            $hooks = $this->app->make(HookManager::class);
            $hooksInstance = new Hooks();
            $hooksInstance->register($hooks);
        } catch (\Throwable $e) {
            // 钩子注册失败不影响应用启动
        }
    }
}
