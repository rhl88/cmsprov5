<?php

namespace App\Apps\CmsproAiproxy;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproAiproxy/Config/aiproxy.php'),
            'apps.cmspro.aiproxy'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerSchedules();
    }

    protected function registerSchedules(): void
    {
        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);

            // 熔断恢复检查 - 每5分钟
            $schedule->call(function () {
                try {
                    $count = app(\App\Apps\CmsproAiproxy\Services\CircuitBreakerService::class)
                        ->recoverChannels();
                    if ($count > 0) {
                        \Illuminate\Support\Facades\Log::info('AI代理熔断恢复', ['recovered' => $count]);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('AI代理熔断恢复失败', ['error' => $e->getMessage()]);
                }
            })->everyFiveMinutes();

            // 健康检查 - 每10分钟
            $schedule->call(function () {
                try {
                    $count = app(\App\Apps\CmsproAiproxy\Services\HealthCheckService::class)
                        ->checkDisabledChannels();
                    if ($count > 0) {
                        \Illuminate\Support\Facades\Log::info('AI代理健康检查', ['recovered' => $count]);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('AI代理健康检查失败', ['error' => $e->getMessage()]);
                }
            })->everyTenMinutes();
        });
    }

    protected function registerRoutes(): void
    {
        // 后台页面路由
        Route::prefix('admin/cmspro/aiproxy')
            ->namespace('App\Apps\CmsproAiproxy\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproAiproxy/Routes/admin.php'));

        // 后台API路由
        Route::prefix('admin/cmspro/aiproxy')
            ->namespace('App\Apps\CmsproAiproxy\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproAiproxy/Routes/admin_api.php'));

        // 代理API路由（对外，仅需API密钥验证）
        Route::namespace('App\Apps\CmsproAiproxy\Controllers\Proxy')
            ->middleware(['api'])
            ->group(base_path('app/Apps/CmsproAiproxy/Routes/proxy.php'));

        // 用户端页面路由
        Route::prefix('user/cmspro/aiproxy')
            ->namespace('App\Apps\CmsproAiproxy\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproAiproxy/Routes/user.php'));

        // 用户端API路由
        Route::prefix('api/user/cmspro/aiproxy')
            ->namespace('App\Apps\CmsproAiproxy\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproAiproxy/Routes/user_api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproAiproxy/Views'),
            'cmspro.aiproxy'
        );
    }
}
