<?php

namespace App\Apps\Payment\Listeners;

use App\Apps\Payment\Events\OrderPaid;
use App\Apps\Payment\Services\ReportService;

class UpdateDailyStatistics
{
    public function handle(OrderPaid $event): void
    {
        app(ReportService::class)->generateDailyReport($event->order->paid_at ?? now()->toDateString());
    }
}
