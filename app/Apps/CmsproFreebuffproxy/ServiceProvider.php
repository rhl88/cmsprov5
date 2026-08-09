<?php

namespace App\Apps\CmsproFreebuffproxy;

use App\Services\HookManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproFreebuffproxy/Config/freebuffproxy.php'),
            'apps.cmspro.freebuffproxy'
        );
    }

    public function boot(): void
    {
        $this->overrideConfigFromDatabase();

        $this->registerRoutes();
        $this->loadViews();
        $this->registerHooks();
    }

    /**
     * 从数据库 settings 表覆盖运行时配置
     */
    protected function overrideConfigFromDatabase(): void
    {
        try {
            if (!Schema::hasTable('app_cmspro_freebuffproxy_settings')) {
                return;
            }

            $settingService = new Services\SettingService();
            $dbSettings = $settingService->getAll();

            foreach ($dbSettings as $code => $value) {
                if ($value !== null && $value !== '') {
                    config(['apps.cmspro.freebuffproxy.' . $code => $value]);
                }
            }
        } catch (\Throwable $e) {
            // 数据库不可用时静默回退到配置文件
        }
    }

    protected function registerRoutes(): void
    {
        // 后台管理路由
        Route::prefix('admin/cmspro/freebuffproxy')
            ->namespace('App\Apps\CmsproFreebuffproxy\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproFreebuffproxy/Routes/web.php'));

        // 对外 OpenAI 兼容 API 路由
        Route::prefix('api/freebuff')
            ->namespace('App\Apps\CmsproFreebuffproxy\Controllers\Proxy')
            ->group(base_path('app/Apps/CmsproFreebuffproxy/Routes/proxy.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproFreebuffproxy/Views'),
            'cmspro.freebuffproxy'
        );
    }

    protected function registerHooks(): void
    {
        $manifest = json_decode(
            file_get_contents(base_path('app/Apps/CmsproFreebuffproxy/manifest.json')),
            true
        );

        if (isset($manifest['hooks'])) {
            $hooksClass = "App\\Apps\\CmsproFreebuffproxy\\{$manifest['hooks']}";
            if (class_exists($hooksClass)) {
                $instance = new $hooksClass;
                $instance->register(app(HookManager::class));
            }
        }
    }
}
