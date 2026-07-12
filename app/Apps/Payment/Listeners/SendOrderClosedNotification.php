<?php

namespace App\Apps\Payment\Listeners;

use App\Apps\Payment\Events\OrderClosed;
use App\Apps\Payment\Services\NotifyService;

class SendOrderClosedNotification
{
    public function handle(OrderClosed $event): void
    {
        app(NotifyService::class)->sendOrderClosedNotification($event->order);
    }
}
