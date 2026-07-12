<?php

namespace App\Apps\CmsproOpencode;

use App\Services\HookManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        // 先加载配置文件作为默认值
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproOpencode/Config/opencode.php'),
            'apps.cmspro.opencode'
        );
    }

    public function boot(): void
    {
        // 从数据库覆盖配置（优先级高于 .env）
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
            // 仅当表存在时才读取，避免安装前报错
            if (!\Illuminate\Support\Facades\Schema::hasTable('app_cmspro_opencode_settings')) {
                return;
            }

            $settingService = new Services\SettingService();
            $dbSettings = $settingService->getAll();

            foreach ($dbSettings as $key => $value) {
                if ($value !== null) {
                    config(['apps.cmspro.opencode.' . $key => $value]);
                }
            }
        } catch (\Throwable $e) {
            // 数据库不可用时静默回退到配置文件
        }
    }

    protected function registerRoutes(): void
    {
        // 后台管理路由
        Route::prefix('admin/cmspro/opencode')
            ->namespace('App\Apps\CmsproOpencode\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproOpencode/Routes/web.php'));

        // 对外 OpenAI 兼容 API 路由（外部工具直接调用）
        Route::prefix('/')
            ->namespace('App\Apps\CmsproOpencode\Controllers\Proxy')
            ->group(base_path('app/Apps/CmsproOpencode/Routes/proxy.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproOpencode/Views'),
            'cmspro.opencode'
        );
    }

    protected function registerHooks(): void
    {
        $manifest = json_decode(
            file_get_contents(base_path('app/Apps/CmsproOpencode/manifest.json')),
            true
        );

        if (isset($manifest['hooks'])) {
            $hooksClass = "App\\Apps\\CmsproOpencode\\{$manifest['hooks']}";
            if (class_exists($hooksClass)) {
                $instance = new $hooksClass;
                $instance->register(app(HookManager::class));
            }
        }
    }
}