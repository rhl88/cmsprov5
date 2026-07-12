<?php

namespace App\Apps\Onlinepay\Events;

use App\Apps\Onlinepay\Models\PayRefund;

class RefundCompleted
{
    public function __construct(public PayRefund $refund) {}
}
