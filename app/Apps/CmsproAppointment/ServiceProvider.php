<?php

namespace App\Apps\CmsproAppointment;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/CmsproAppointment/Config/appointment.php'),
            'apps.cmspro.appointment'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerEventListeners();
    }

    protected function registerRoutes(): void
    {
        // 后台页面路由
        Route::prefix('admin/cmspro/appointment')
            ->namespace('App\Apps\CmsproAppointment\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproAppointment/Routes/admin.php'));

        // 后台API路由
        Route::prefix('admin/cmspro/appointment')
            ->namespace('App\Apps\CmsproAppointment\Controllers\Admin')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/CmsproAppointment/Routes/admin_api.php'));

        // 用户端页面路由
        Route::prefix('user/cmspro/appointment')
            ->namespace('App\Apps\CmsproAppointment\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproAppointment/Routes/user.php'));

        // 用户端API路由
        Route::prefix('api/user/cmspro/appointment')
            ->namespace('App\Apps\CmsproAppointment\Controllers\User')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/CmsproAppointment/Routes/user_api.php'));

        // 前台H5路由
        $this->registerHomeRoutes();
    }

    protected function registerHomeRoutes(): void
    {
        $accessMode = $this->getConfigValue('access_mode', 'path');

        if ($accessMode === 'domain') {
            $domainConfig = $this->getConfigValue('access_domain', '');
            if (!empty($domainConfig)) {
                $domains = array_map('trim', explode(',', $domainConfig));
                foreach ($domains as $domain) {
                    Route::domain($domain)
                        ->middleware(['web'])
                        ->namespace('App\Apps\CmsproAppointment\Controllers\Home')
                        ->group(base_path('app/Apps/CmsproAppointment/Routes/home.php'));

                    Route::domain($domain)
                        ->prefix('api/cmspro/appointment')
                        ->middleware(['throttle:60,1'])
                        ->namespace('App\Apps\CmsproAppointment\Controllers\Api')
                        ->group(base_path('app/Apps/CmsproAppointment/Routes/home_api.php'));
                }
            }
        } else {
            $path = $this->getConfigValue('access_path', 'appointment');
            Route::prefix($path)
                ->middleware(['web'])
                ->namespace('App\Apps\CmsproAppointment\Controllers\Home')
                ->group(base_path('app/Apps/CmsproAppointment/Routes/home.php'));

            Route::prefix('api/cmspro/appointment')
                ->middleware(['throttle:60,1'])
                ->namespace('App\Apps\CmsproAppointment\Controllers\Api')
                ->group(base_path('app/Apps/CmsproAppointment/Routes/home_api.php'));
        }
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/CmsproAppointment/Views'),
            'cmspro.appointment'
        );
    }

    protected function registerEventListeners(): void
    {
        // 支付事件监听（Onlinepay 可选依赖，运行时检测）
        if (class_exists(\App\Apps\Onlinepay\Events\OrderPaid::class)) {
            \Event::listen(
                \App\Apps\Onlinepay\Events\OrderPaid::class,
                Listeners\HandleAppointmentPaymentSuccess::class
            );
        }
        if (class_exists(\App\Apps\Onlinepay\Events\RefundCompleted::class)) {
            \Event::listen(
                \App\Apps\Onlinepay\Events\RefundCompleted::class,
                Listeners\HandleAppointmentRefund::class
            );
        }
    }

    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_appointment_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
