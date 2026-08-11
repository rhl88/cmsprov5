<?php

namespace App\Apps\Onlinepay\Events;

use App\Apps\Onlinepay\Models\Transfer;

class TransferCompleted
{
    public function __construct(public Transfer $transfer)
    {
    }
}