<?php

return [
    'cache' => [
        'fresh' => (int) env('CATALOG_CACHE_FRESH_MINUTES', 5),
        'stale' => (int) env('CATALOG_CACHE_STALE_MINUTES', 15),
    ],

    'pagination' => [
        'default_per_page' => 15,
        'max_per_page' => 100,
    ],

    'category' => [
        'included_products_limit' => 50,
    ],

    'media' => [
        'disk' => env('CATALOG_MEDIA_DISK', 'public'),
        'products_directory' => 'products',
        'allowed_types' => ['jpg', 'jpeg', 'png', 'webp'],
        'max_kb' => 2048,
        'max_width' => 4096,
        'max_height' => 4096,
    ],

    'rate_limits' => [
        'api_per_minute' => (int) env('RATE_LIMIT_API_PER_MINUTE', 60),
        'register_per_minute' => (int) env('RATE_LIMIT_REGISTER_PER_MINUTE', 5),
        'refresh_per_minute' => (int) env('RATE_LIMIT_REFRESH_PER_MINUTE', 15),
        'login_account_per_hour' => (int) env('RATE_LIMIT_LOGIN_ACCOUNT_PER_HOUR', 100),
        'login_ip_per_minute' => (int) env('RATE_LIMIT_LOGIN_IP_PER_MINUTE', 30),
        'login_failures_per_minute' => (int) env('RATE_LIMIT_LOGIN_FAILURES_PER_MINUTE', 5),
        'forgot_email_requests' => (int) env('RATE_LIMIT_FORGOT_EMAIL_REQUESTS', 1),
        'forgot_email_minutes' => (int) env('RATE_LIMIT_FORGOT_EMAIL_MINUTES', 1),
        'forgot_email_per_hour' => (int) env('RATE_LIMIT_FORGOT_EMAIL_PER_HOUR', 5),
        'forgot_ip_per_hour' => (int) env('RATE_LIMIT_FORGOT_IP_PER_HOUR', 20),
        'reset_ip_per_hour' => (int) env('RATE_LIMIT_RESET_IP_PER_HOUR', 10),
    ],
];
