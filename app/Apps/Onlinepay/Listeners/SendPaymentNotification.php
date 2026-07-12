<?php

namespace App\Apps\Onlinepay\Listeners;

use App\Apps\Onlinepay\Events\OrderPaid;
use App\Apps\Onlinepay\Services\NotifyService;

class SendPaymentNotification
{
    public function handle(OrderPaid $event): void
    {
        app(NotifyService::class)->sendPaymentNotification($event->order);
    }
}
