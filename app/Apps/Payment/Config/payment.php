<?php

return [
    'order_prefix' => env('PAYMENT_ORDER_PREFIX', 'PAY'),
    'order_timeout' => env('PAYMENT_ORDER_TIMEOUT', 30),
    'notify_max_retry' => env('PAYMENT_NOTIFY_MAX_RETRY', 5),
    'enable_risk_check' => env('PAYMENT_ENABLE_RISK_CHECK', true),
    'env' => env('PAYMENT_ENV', 'sandbox'),
];
