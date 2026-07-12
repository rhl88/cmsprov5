<?php

namespace App\Apps\Onlinepay\Events;

use App\Apps\Onlinepay\Models\PayOrder;

class OrderClosed
{
    public function __construct(public PayOrder $order) {}
}
