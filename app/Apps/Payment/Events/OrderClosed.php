<?php

namespace App\Apps\Payment\Events;

use App\Apps\Payment\Models\PayOrder;

class OrderClosed
{
    public function __construct(public PayOrder $order) {}
}
