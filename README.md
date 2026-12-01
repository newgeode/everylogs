# EveryLogs - Zero-config global middleware to log every HTTP request activity in Laravel.

EveryLogs is Laravel middleware that records HTTP request activity in the configurable `ng_everylogs` database table.

It can record request IDs, authenticated users, client and device details, bot classification, optional IP geolocation, route information, response status, request duration, memory usage, and filtered request and JSON response payloads.

## Requirements

- PHP 8.1 or later (Laravel 13 requires PHP 8.3 or later)
- Laravel 10, 11, 12, or 13

## Installation

Install the package:

```bash
composer require newgeode/everylogs
```

Laravel package discovery registers the service provider. The provider loads the package migration and registers the `everylogs` middleware alias.

Run the migration:

```bash
php artisan migrate
```

### Register middleware

To log all requests in Laravel 11 or later, append EveryLogs in the existing `withMiddleware` callback in `bootstrap/app.php`:

```php
use NewGeode\EveryLogs\Http\Middleware\EveryLogs;

// Add inside the existing withMiddleware callback:
$middleware->append(EveryLogs::class);
```

For Laravel 10, add `\NewGeode\EveryLogs\Http\Middleware\EveryLogs::class` to the global `$middleware` array in `app/Http/Kernel.php`.

Alternatively, log only selected routes using the registered alias:

```php
Route::middleware('everylogs')->group(function () {
    // Routes to log
});
```

### Publish configuration

EveryLogs uses package defaults if you do not publish its config. To customize them, run:

```bash
php artisan vendor:publish --tag=everylogs-publish-config
```

This creates `config/everylogs.php`. If changing `table_name`, do so before migrating the table.

### Existing installations and schema updates

If you already ran the package migration before changing to a newer schema, Laravel will not rerun that migration just because its file changed. Add a new application migration to alter the existing table; do not rely on editing the already-applied package migration to update production databases.

## Configuration

The package config defaults are:

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `true` | Enables request logging; controlled by `EVL_ENABLED`. |
| `table_name` | `ng_everylogs` | Log table name. |
| `ignore_paths` | `up`, `_debugbar*`, `telescope*`, `horizon*` | Paths excluded from logging. |
| `log_request_id` | `false` | Generates or accepts a UUID request ID and returns it in `X-Request-ID`; controlled by `EVL_LOG_REQUEST_ID`. |
| `log_request_payload` | `true` | Saves filtered request payloads; controlled by `EVL_LOG_REQUEST`. |
| `log_response_payload` | `true` | Saves filtered JSON object/array response bodies; controlled by `EVL_LOG_RESPONSE`. |
| `hidden_fields` | Common password/token names | Field keys masked in payloads and query parameters; matching is case-insensitive. Add your application's sensitive field names. |
| `ip_info.enabled` | `false` | Enables IP geolocation lookups; controlled by `EVL_IP_INFO_ENABLED`. |
| `ip_info.plan` | `lite` | Supported plans: `lite`, `core`, `plus`, `max`, `custom`; controlled by `EVL_IP_INFO_PLAN`. |
| `ip_info.token` | Empty | IPinfo API token; controlled by `EVL_IP_INFO_TOKEN`. |
| `ip_info.connect_timeout` | `2` seconds | IPinfo connection timeout; controlled by `EVL_IP_INFO_CONNECT_TIMEOUT`. |
| `ip_info.timeout` | `5` seconds | Maximum IPinfo request duration; controlled by `EVL_IP_INFO_TIMEOUT`. |

After changing configuration when config caching is enabled, refresh the cache:

```bash
php artisan config:clear
```

### Request and response payload logging

Request and response payload logging are disabled by default in the package config. Request payloads are recorded for methods other than `GET` and `HEAD`; response payloads are recorded only when the response body decodes to a JSON object or array. Other response bodies are left null.

```dotenv
EVL_LOG_REQUEST=false
EVL_LOG_RESPONSE=false
```

Set either variable to `true` to enable that payload type. Fields whose keys match `hidden_fields` are replaced with a mask, including nested fields in JSON structures. Payload logging can capture personal or sensitive data and increase storage and processing costs; review the hidden-field list and consider disabling payload logging in production.

### Request IDs

When `log_request_id` is enabled, EveryLogs accepts an incoming `X-Request-ID` only if it is a UUID; otherwise, it generates a UUID. The ID is attached to the request log and returned in the response header.

## IP geolocation

Get a free API key from: https://ipinfo.io/signup

IP geolocation is optional and disabled by default. To enable it, set the relevant environment variables:

```dotenv
EVL_IP_INFO_ENABLED=true
EVL_IP_INFO_PLAN=lite
EVL_IP_INFO_TOKEN=your-ipinfo-token
EVL_IP_INFO_CONNECT_TIMEOUT=2
EVL_IP_INFO_TIMEOUT=5
```

Keep API tokens out of source control and set them in the deployment environment. IPinfo lookups require network access and are bounded by the configured timeouts.

### Applications behind a proxy or Cloudflare

EveryLogs uses Laravel's `$request->ip()`. If the application is behind a reverse proxy or Cloudflare, configure trusted proxies so Laravel can determine the visitor IP from forwarded headers. The companion `newgeode/webguard` package provides trusted-proxy settings:

```bash
composer require newgeode/webguard
php artisan vendor:publish --tag=webguard-publish-config
```

In `config/webguard.php`, enable trusted proxies and set the actual proxy addresses or CIDR ranges. For Cloudflare, use its currently published proxy ranges and keep them updated:

```php
'trusted_proxies' => [
    'enabled' => true,
    'proxies' => [
        // Add trusted proxy IP addresses or CIDR ranges here.
    ],
],
```

Register WebGuard before EveryLogs in the middleware stack so proxy settings are applied before EveryLogs reads the client IP. Do not trust `'*'` on an internet-facing application; trusting forwarded headers from any client can allow IP spoofing.

## Logged columns

The migration creates these groups of columns:

- **Identity:** `request_id`, `causer_type`, `causer_id`
- **Client:** `ip_address`, `os`, `device`, `client_type`, `client_name`, `client_version`, `useragent`
- **Location:** `location`, `geolocation`
- **Request and subject:** `event`, `method`, `url`, `path`, `route`, `subject_type`, `subject_id`
- **Response and performance:** `status`, `request_payload`, `response_payload`, `duration_ms`, `memory_mb`
- **Other:** `time_zone`, `locale`, `created_at`

## Querying logs

Use the package model to retrieve entries:

```php
use NewGeode\EveryLogs\Models\EveryLogs;

$recentRequests = EveryLogs::latest()->limit(100)->get();
```

The model casts `request_payload`, `response_payload`, and `geolocation` to arrays.

## Privacy and support

Request logs may contain personal or sensitive information. Review your retention and access controls, configure `hidden_fields` for application-specific secrets, and avoid placing credentials in URLs. When a route is matched, the URL and path use the route template rather than actual path parameter values. Query and payload fields matching `hidden_fields` are masked.

For support, open an issue in the repository from which you installed the package. Include PHP and Laravel versions and a concise reproduction, but do not include API tokens, credentials, or real user request data.
