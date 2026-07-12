<?php

namespace App\Apps\Payment\Listeners;

use App\Apps\Payment\Events\OrderPaid;
use App\Apps\Payment\Services\NotifyService;

class SendPaymentNotification
{
    public function handle(OrderPaid $event): void
    {
        app(NotifyService::class)->sendPaymentNotification($event->order);
    }
}
