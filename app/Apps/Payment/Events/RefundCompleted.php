<?php

namespace App\Apps\Payment\Events;

use App\Apps\Payment\Models\PayRefund;

class RefundCompleted
{
    public function __construct(public PayRefund $refund) {}
}
