<?php

return [

    'enabled' => env('EVL_ENABLED', false),

    /*
     * Database table name for storing logs.
     * You can change this to any valid table name you prefer.
     * Note: Change before running migrations to avoid issues with existing data.
     */
    'table_name' => 'ng_everylogs',


    /*
     * Error logs configuration.
     */
    'error_logs_config' => [

        /*
         * Log channel name.
         * This is the name of the log channel that will be used for EveryLogs error logs.
         */
        'channel' => env('EVL_LOG_CHANNEL', 'everylogs'),

        /*
         * Log channel driver.
         * Options: 'single', 'daily', 'slack', 'syslog', 'errorlog', etc.
         */
        'driver' => env('EVL_LOG_DRIVER', 'single'),

        /*
         * Log file path.
         * This is where the EveryLogs error logs file will be stored.
         */
        'path' => env('EVL_LOG_PATH', 'logs/everylogs/everylogs.log'),

        /*
         * Log level.
         * Options: 'debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'
         */
        'level' => env('EVL_LOG_LEVEL', 'debug'),

        /*
         * Number of days to retain log files.
         * Older log files will be automatically deleted after this period.
         */
        'retention_days' => env('EVL_LOG_RETENTION_DAYS', 30),
    ],

    /*
     * Accept client hints for geolocation and network information.
     * If enabled, the package will use client hints to improve the accuracy of the geolocation data.
     */
    'accept_client_hints' => env('EVL_ACCEPT_CLIENT_HINTS', false),

    /*
     * Log the request ID in the application logs.
     * If enabled, the request ID will be included in the log entries for better traceability.
     * X-Request-ID header will be set in the response for client-side tracking.
     * Note: This feature requires the application to support request ID logging.
     */
    'log_request_id' => env('EVL_LOG_REQUEST_ID', false),

    /*
     * Store filtered request input for non-GET/HEAD requests.
     * Disable by default; set EVL_LOG_REQUEST=true to enabled.
     * Review hidden_fields and consider payload size, privacy, and performance.
     */
    'log_request_payload' => env('EVL_LOG_REQUEST', false),

    /*
     * Store filtered JSON object/array response bodies.
     * Disable by default; set EVL_LOG_RESPONSE=true to enabled.
     * Review hidden_fields and consider payload size, privacy, and performance.
     */
    'log_response_payload' => env('EVL_LOG_RESPONSE', false),

    /* 
     * Ignore certain paths from logging.
     * These paths will not be logged by EveryLogs.
     * You can use wildcards (*) to match multiple routes.
     * Example: 'admin/*' will ignore all routes under the 'admin' prefix.
     */
    'ignore_paths' => env('EVL_IGNORE_PATHS', [
        'up',
        '_debugbar*',
        'telescope*',
        'horizon*',
    ]),

    /*
     * Fields that should be hidden in the payload for security and privacy reasons.
     * These fields will be masked or removed from the log entries.
     */
    'hidden_fields' => env('EVL_HIDDEN_FIELDS', [
        '_token',
        'csrf_token',
        'csrf',
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'old_password',

        'token',
        'access_token',
        'refresh_token',
        'id_token',
        'reset_token',
        'verification_token',

        'secret',
        'client_secret',
        'client_id',
        'api_key',
        'private_key',
        'signing_key',
        'encryption_key',

        'authorization',
        'auth',
        'cookie',
        'set-cookie',
        'session',
        'session_id',

        'otp',
        'otp_code',
        'verification_code',
        'recovery_code',

        'signature',
        'card_number',
        'cvv',
        'cvc',
        'pin',
    ]),

    /*
     * Retrieve geolocation and network information for an IP address.
     *
     * Supported IP versions:
     *
     * - IPv4
     * - IPv6
     *
     * Current provider: https://ipinfo.io
     *
     * Supported API plans:
     *
     * - lite
     * - core
     * - plus
     * - max
     * - custom
     *
     * Note:
     *
     * - An Internet connection is required.
     * - Some plans require an API token.
     * - Free plans may have request limits.
     * - Proxy detection is not supported by this package.
     * - For proxy detection, consider using a dedicated package "newgeode/webguard" which provides advanced bot protection and IP intelligence features.
     */
    'ipinfo' => [

        'enabled' => env('EVL_IPINFO', false),

        // API plan.
        'plan' => env('EVL_IPINFO_PLAN', 'lite'), // Supported plans: lite, core, plus, max, custom

        // API access token.
        'token' => env('EVL_IPINFO_TOKEN', ''),

        // Connection timeout in seconds.
        'connect_timeout' => env('EVL_IPINFO_CONNECT_TIMEOUT', 2),

        // Request timeout in seconds.
        'timeout' => env('EVL_IPINFO_TIMEOUT', 5),

        /*
         * Store IPinfo data in cache.
         * This helps prevent multiple API calls for the same IP address and avoids unnecessary API requests.
         */
        'store_in_cache' => env('EVL_IPINFO_STORE_IN_CACHE', true),

        // Cache configuration.
        'cache_config' => [

            // Default cache driver.
            'default' => env('EVL_IPINFO_CACHE_DRIVER', 'everylogs_ipinfo'),

            // IPinfo cache configuration.
            'everylogs_ipinfo' => [
                'driver' => 'file',
                'path' => storage_path('framework/cache/everylogs/ipinfo/data'),
                'lock_path' => storage_path('framework/cache/everylogs/ipinfo/locks'),
            ],

            /*
             * Cache refresh.
             * According to ipinfo database update schedule.
             */
            'cache_refresh' => [
                'timezone' => 'UTC',
                'hour' => 16,
                'minute' => 5, // Buffer time
                'second' => 0,
            ],
        ],
    ],
];