<?php

namespace App\Apps\Payment\Events;

use App\Apps\Payment\Models\PayOrder;

class OrderPaid
{
    public function __construct(public PayOrder $order) {}
}
