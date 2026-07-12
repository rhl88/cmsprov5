<?php

namespace App\Apps\Onlinepay\Listeners;

use App\Apps\Onlinepay\Events\OrderPaid;
use App\Apps\Onlinepay\Services\StatService;

class UpdateDailyStatistics
{
    public function handle(OrderPaid $event): void
    {
        app(StatService::class)->generateDailyStats($event->order->paid_at?->toDateString());
    }
}
