<?php

namespace App\Apps\Payment\Listeners;

use App\Apps\Payment\Events\RefundCompleted;
use App\Apps\Payment\Services\NotifyService;

class SendRefundNotification
{
    public function handle(RefundCompleted $event): void
    {
        app(NotifyService::class)->sendRefundNotification($event->refund);
    }
}
