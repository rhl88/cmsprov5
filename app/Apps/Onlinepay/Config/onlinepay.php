<?php

return [
    'order_prefix' => env('ONLINEPAY_ORDER_PREFIX', 'ONL'),
    'order_timeout' => (int) env('ONLINEPAY_ORDER_TIMEOUT', 30),
    'notify_max_retry' => (int) env('ONLINEPAY_NOTIFY_MAX_RETRY', 5),
];
