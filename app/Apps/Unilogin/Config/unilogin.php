<?php

return [
    'system_name' => env('UNILOGIN_SYSTEM_NAME', 'UniLogin'),
    'enable_registration' => env('UNILOGIN_ENABLE_REGISTRATION', true),
    'enable_social_login' => env('UNILOGIN_ENABLE_SOCIAL_LOGIN', true),
    'enable_2fa' => env('UNILOGIN_ENABLE_2FA', true),
    'max_login_attempts' => env('UNILOGIN_MAX_LOGIN_ATTEMPTS', 5),
    'lock_duration' => env('UNILOGIN_LOCK_DURATION', 30),
    'session_timeout' => env('UNILOGIN_SESSION_TIMEOUT', 30),
    'password_min_length' => env('UNILOGIN_PASSWORD_MIN_LENGTH', 8),
    'enable_captcha' => env('UNILOGIN_ENABLE_CAPTCHA', true),
    'verify_code_length' => 6,
    'verify_code_ttl' => 300,
    'oauth_state_ttl' => 600,
    'authorization_code_ttl' => 600,
];
