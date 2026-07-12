<?php

namespace App\Apps\Payment;

use App\Apps\Payment\Events\OrderClosed;
use App\Apps\Payment\Events\OrderPaid;
use App\Apps\Payment\Events\RefundCompleted;
use App\Apps\Payment\Listeners\NotifyPayclientOnOrderPaid;
use App\Apps\Payment\Listeners\SendOrderClosedNotification;
use App\Apps\Payment\Listeners\SendPaymentNotification;
use App\Apps\Payment\Listeners\SendRefundNotification;
use App\Apps\Payment\Listeners\UpdateDailyStatistics;
use App\Apps\Payment\Listeners\UpdateOrderRefundStatus;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

class ServiceProvider extends BaseServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path('app/Apps/Payment/Config/payment.php'),
            'apps.payment'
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
        Route::prefix('admin/payment')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Payment/Routes/web.php'));

        Route::prefix('admin/payment/api')
            ->middleware(['web', 'auth:admin'])
            ->group(base_path('app/Apps/Payment/Routes/api_admin.php'));

        Route::prefix('api/payment/v1')
            ->middleware(['throttle:60,1'])
            ->group(base_path('app/Apps/Payment/Routes/api.php'));
    }

    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path('app/Apps/Payment/Views'),
            'payment'
        );
    }

    protected function registerHooks(): void
    {
        $hooks = $this->app->make(Hooks::class);
        $hookManager = $this->app->make(\App\Services\HookManager::class);
        $hooks->register($hookManager);
    }

    protected function registerEventListeners(): void
    {
        \Event::listen(OrderPaid::class, SendPaymentNotification::class);
        \Event::listen(OrderPaid::class, UpdateDailyStatistics::class);
        \Event::listen(OrderPaid::class, NotifyPayclientOnOrderPaid::class);
        \Event::listen(OrderClosed::class, SendOrderClosedNotification::class);
        \Event::listen(RefundCompleted::class, SendRefundNotification::class);
        \Event::listen(RefundCompleted::class, UpdateOrderRefundStatus::class);
    }

    protected function registerCommands(): void
    {
        $this->commands([
            Console\CloseExpiredOrders::class,
            Console\ReconcileDaily::class,
            Console\RetryPendingNotifications::class,
        ]);
    }

    protected function registerSchedules(): void
    {
        $this->app->booted(function () {
            $schedule = $this->app->make(\Illuminate\Console\Scheduling\Schedule::class);

            $schedule->command('payment:close-expired')->everyMinute();
            $schedule->command('payment:reconcile-daily')->dailyAt('02:00');
            $schedule->command('payment:retry-notifications')->everyFiveMinutes();
        });
    }
}
