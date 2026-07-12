<?php

namespace App\Apps\Onlinepay;

use App\Apps\Onlinepay\Events\OrderPaid;
use App\Apps\Onlinepay\Events\RefundCompleted;
use App\Apps\Onlinepay\Listeners\RechargeToFinance;
use App\Apps\Onlinepay\Listeners\RefundDeductFinance;
use App\Apps\Onlinepay\Listeners\SendPaymentNotification;
use App\Apps\Onlinepay\Listeners\UpdateDailyStatistics;
use App\Services\HookManager;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/Onlinepay/Config/onlinepay.php'),
            'apps.onlinepay'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerHooks();
        $this->registerEventListeners();
        $this->registerCommands();
        $this->registerSchedules();
    }

    protected function registerRoutes(): void
    {
        Route::prefix('admin/onlinepay')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Onlinepay/Routes/admin.php'));

        Route::prefix('admin/onlinepay/api')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Onlinepay/Routes/admin_api.php'));

        Route::prefix('user/onlinepay')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/Onlinepay/Routes/user.php'));

        Route::prefix('api/user/onlinepay')
            ->middleware(['web', 'auth:web'])
            ->group(base_path('app/Apps/Onlinepay/Routes/user_api.php'));

        Route::prefix('api/onlinepay/v1')
            ->middleware(['throttle:60,1'])
            ->group(base_path('app/Apps/Onlinepay/Routes/api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Onlinepay/Views'),
            'onlinepay'
        );
    }

    protected function registerHooks(): void
    {
        $hooks = $this->app->make(Hooks::class);
        $hookManager = $this->app->make(HookManager::class);
        $hooks->register($hookManager);
    }

    protected function registerEventListeners(): void
    {
        Event::listen(OrderPaid::class, RechargeToFinance::class);
        Event::listen(OrderPaid::class, SendPaymentNotification::class);
        Event::listen(OrderPaid::class, UpdateDailyStatistics::class);
        Event::listen(RefundCompleted::class, RefundDeductFinance::class);
    }

    protected function registerCommands(): void
    {
        $this->commands([
            Console\CloseExpiredOrders::class,
            Console\GenerateDailyStats::class,
        ]);
    }

    protected function registerSchedules(): void
    {
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);

            $schedule->command('onlinepay:close-expired')->everyMinute();
            $schedule->command('onlinepay:generate-stats')->dailyAt('01:00');
        });
    }
}
