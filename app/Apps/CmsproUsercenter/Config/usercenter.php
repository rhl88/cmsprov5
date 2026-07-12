<?php

return [
    'oauth' => [
        'auth_code_ttl' => 300,
        'access_token_ttl' => 7200,
        'refresh_token_ttl' => 2592000,
    ],
    'sync' => [
        'retry_interval' => 300,
        'max_retry' => 3,
        'batch_size' => 100,
    ],
    'webhook' => [
        'timeout' => 10,
        'timestamp_tolerance' => 300,
    ],
];
