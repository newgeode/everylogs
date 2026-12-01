<?php

return [

    'enabled' => env('EVL_ENABLED', true),

    /*
     * Database table name for storing logs.
     * You can change this to any valid table name you prefer.
     * Note: Change before running migrations to avoid issues with existing data.
     */
    'table_name' => 'ng_everylogs',

    /* 
     * Ignore certain paths from logging.
     * These paths will not be logged by EveryLogs.
     * You can use wildcards (*) to match multiple routes.
     * Example: 'admin/*' will ignore all routes under the 'admin' prefix.
     */
    'ignore_paths' => [
        'up',
        '_debugbar*',
        'telescope*',
        'horizon*',
    ],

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
     * Fields that should be hidden in the payload for security and privacy reasons.
     * These fields will be masked or removed from the log entries.
     */
    'hidden_fields' => [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'secret',
        'authorization',
        'access_token',
        'code',
        'auth',
        'key',
        'api_key',
        'private_key',
        'signing_key',
        'encryption_key',
        'access_token',
        'refresh_token',
        'client_secret',
        'signature',
    ],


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
    'ip_info' => [

        'enabled' => env('EVL_IP_INFO_ENABLED', false),

        // API plan.
        'plan' => env('EVL_IP_INFO_PLAN', 'lite'), // Supported plans: lite, core, plus, max, custom

        // API access token.
        'token' => env('EVL_IP_INFO_TOKEN', ''),

        // Connection timeout in seconds.
        'connect_timeout' => env('EVL_IP_INFO_CONNECT_TIMEOUT', 2),

        // Request timeout in seconds.
        'timeout' => env('EVL_IP_INFO_TIMEOUT', 5),
    ],
];