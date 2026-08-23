<?php

return [
    'path' => base_path('app/Apps'),
    'public_path' => public_path('apps'),
    'package_path' => storage_path('app_packages'),
    'table_prefix' => 'app_',
    'db_table_prefix' => 'app_',

    'site_key' => env('CMSPRO_SITE_KEY', ''),

    'market' => [
        'enabled' => env('APP_MARKET_ENABLED', true),
        'api_url' => env('APP_MARKET_URL', 'https://market.cmspro.com'),
        'api_key' => env('APP_MARKET_KEY', ''),
        'cache_ttl' => env('APP_MARKET_CACHE_TTL', 3600),
        'verify_signature' => env('APP_MARKET_VERIFY_SIGNATURE', true),
        'public_key' => env('APP_MARKET_PUBLIC_KEY', ''),
    ],
];
