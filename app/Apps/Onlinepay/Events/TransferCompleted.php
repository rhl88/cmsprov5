<?php

namespace App\Apps\Onlinepay\Events;

use App\Apps\Onlinepay\Models\Transfer;

class TransferCompleted
{
    public Transfer $transfer;

    public function __construct(Transfer $transfer)
    {
        $this->transfer = $transfer;
    }
}