<?php

namespace App\Apps\Boxcode;

use App\Apps\Boxcode\Middleware\RedirectIfGuest;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/Boxcode/Config/boxcode.php'),
            'apps.boxcode'
        );

        // 注册 boxcode_url 辅助函数
        require_once base_path('app/Apps/Boxcode/helpers.php');
    }

    public function boot(): void
    {
        $this->registerMiddleware();
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerMiddleware(): void
    {
        $this->app['router']->aliasMiddleware('boxcode.auth', RedirectIfGuest::class);
    }

    protected function registerRoutes(): void
    {
        // 后台路由始终使用路径前缀
        Route::prefix('admin/boxcode')
            ->namespace('App\Apps\Boxcode\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Boxcode/Routes/admin.php'));

        // 前端路由根据配置动态注册
        $this->registerFrontRoutes();

        // API 路由始终使用路径前缀
        Route::prefix('api/boxcode')
            ->namespace('App\Apps\Boxcode\Controllers\Front')
            ->middleware(['web'])
            ->group(base_path('app/Apps/Boxcode/Routes/front-api.php'));
    }

    protected function registerFrontRoutes(): void
    {
        $accessMode = $this->getConfigValue('access_mode', 'path');

        if ($accessMode === 'domain') {
            $domain = $this->getConfigValue('access_domain', '');
            if (empty($domain)) {
                return; // 未配置域名则不注册前端路由
            }

            // 域名前端路由可能已由 AppServiceProvider 提前注册（确保优先于兜底路由）
            // 此处仅在前端路由未提前注册时才注册
            if (!$this->app->bound('domain_routes_registered.boxcode')) {
                Route::domain($domain)
                    ->namespace('App\Apps\Boxcode\Controllers\Front')
                    ->middleware(['web'])
                    ->group(base_path('app/Apps/Boxcode/Routes/front.php'));
            }
        } else {
            // 路径前缀模式
            $path = $this->getConfigValue('access_path', 'boxcode');
            Route::prefix($path)
                ->namespace('App\Apps\Boxcode\Controllers\Front')
                ->middleware(['web'])
                ->group(base_path('app/Apps/Boxcode/Routes/front.php'));
        }
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Boxcode/Views'),
            'boxcode'
        );
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_boxcode_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
