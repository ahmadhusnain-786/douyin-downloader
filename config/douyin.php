<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HTTP resolver
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('DOUYIN_RESOLVER_TIMEOUT', 10),
    'connect_timeout' => (int) env('DOUYIN_CONNECT_TIMEOUT', 5),
    'user_agent' => env(
        'DOUYIN_USER_AGENT',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
        . '(KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36'
    ),

    /*
    |--------------------------------------------------------------------------
    | Allowed hosts (SSRF protection)
    |--------------------------------------------------------------------------
    */
    'allowed_hosts' => [
        'douyin.com',
        'www.douyin.com',
        'v.douyin.com',
        'iesdouyin.com',
        'www.iesdouyin.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    */
    'max_file_size' => (int) env('DOUYIN_MAX_FILE_SIZE', 500 * 1024 * 1024), // 500 MB
    'media_cache_ttl' => (int) env('MEDIA_CACHE_TTL', 600),                   // 10 min
    'download_token_ttl' => (int) env('DOWNLOAD_TOKEN_TTL', 600),             // 10 min

    /*
    |--------------------------------------------------------------------------
    | Rate limits
    |--------------------------------------------------------------------------
    */
    'rate_limit' => [
        'resolve_per_minute' => (int) env('RESOLVER_RATE_LIMIT', 10),
        'download_per_hour' => (int) env('DOWNLOAD_RATE_LIMIT', 20),
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature flags
    |--------------------------------------------------------------------------
    */
    'enabled' => (bool) env('DOUYIN_ENABLED', true),
    'use_mock' => (bool) env('DOUYIN_USE_MOCK', false),

];