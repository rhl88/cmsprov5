<?php

namespace App\Apps\CmsproUsercenter;

use App\Models\ConfigItem;
use App\Apps\CmsproUsercenter\Controllers\Slave\LoginController;
use App\Apps\CmsproUsercenter\Controllers\Slave\CallbackController;
use App\Apps\CmsproUsercenter\Controllers\Slave\SyncReceiverController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproUsercenter/Config/usercenter.php'),
            'apps.cmspro.usercenter'
        );

        // 注册中间件别名
        $this->app['router']->aliasMiddleware(
            'usercenter.token',
            \App\Apps\CmsproUsercenter\Http\Middleware\VerifyAccessToken::class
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
        // 后台视图路由
        Route::prefix('admin/cmspro/usercenter')
            ->namespace('App\Apps\CmsproUsercenter\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproUsercenter/Routes/admin.php'));

        // 后台API路由
        Route::prefix('admin/cmspro/usercenter')
            ->namespace('App\Apps\CmsproUsercenter\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproUsercenter/Routes/admin_api.php'));

        // 主站模式路由（根据配置动态注册）
        $siteRole = $this->getConfigValue('site_role', 'master');

        // 主站API路由始终注册（token端点、资源端点、连接测试）— 无状态接口，不受角色限制
        // 使用 api 中间件组（不含 CSRF 验证），允许从站跨域 POST 请求
        Route::prefix('usercenter/oauth')
            ->namespace('App\Apps\CmsproUsercenter\Controllers\Master')
            ->middleware(['api'])
            ->group(base_path('app/Apps/CmsproUsercenter/Routes/master_api.php'));

        // 从站路由始终注册（登录跳转、回调、同步接收）— 公开接口，不受角色限制
        // GET 路由用 web 中间件（需要 session），POST 同步路由用 api 中间件（不含 CSRF）
        Route::prefix('usercenter')
            ->namespace('App\Apps\CmsproUsercenter\Controllers\Slave')
            ->middleware(['web'])
            ->group(function () {
                Route::get('/login', [LoginController::class, 'login']);
                Route::get('/callback', [CallbackController::class, 'callback']);
            });

        Route::prefix('usercenter')
            ->namespace('App\Apps\CmsproUsercenter\Controllers\Slave')
            ->middleware(['api'])
            ->group(function () {
                Route::post('/sync', [SyncReceiverController::class, 'receive']);
            });

        if ($siteRole === 'master') {
            // 主站OAuth授权页面（需用户登录）
            Route::prefix('usercenter/oauth')
                ->namespace('App\Apps\CmsproUsercenter\Controllers\Master')
                ->middleware(['web', 'auth:web'])
                ->group(base_path('app/Apps/CmsproUsercenter/Routes/master.php'));
        }
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproUsercenter/Views'),
            'cmspro.usercenter'
        );
    }

    protected function registerHooks(): void
    {
        $manifest = json_decode(
            file_get_contents(base_path('app/Apps/CmsproUsercenter/manifest.json')),
            true
        );

        if (isset($manifest['hooks'])) {
            $hooksClass = "App\\Apps\\CmsproUsercenter\\{$manifest['hooks']}";
            if (class_exists($hooksClass)) {
                $instance = new $hooksClass;
                $instance->register(app(\App\Services\HookManager::class));
            }
        }
    }

    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_usercenter_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
