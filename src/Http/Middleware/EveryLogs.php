<?php

namespace NewGeode\EveryLogs\Http\Middleware;


use Composer\InstalledVersions;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use Symfony\Component\HttpFoundation\Response;


use Closure;
use Throwable;

use NewGeode\EveryLogs\Support\IPinfo\IPinfo;

use NewGeode\EveryLogs\Models\EveryLogs as EVLModel;


class EveryLogs {

    /**
     * Handle an incoming request.
     *
     * @param Request $request The incoming HTTP request.
     * @param Closure $next The next middleware in the pipeline.
     * @return Response The HTTP response after processing the request.
     */
    public function handle(Request $request, Closure $next): Response {

        if(config('everylogs.enabled', true)){

            $rid_enabled = config('everylogs.log_request_id', false);
           
            $request_id = null;

            if($rid_enabled){
                $incoming = $request->header('X-Request-ID');
                $request_id = ($incoming && Str::isUuid($incoming)) ? $incoming : (string) Str::uuid();
                
                $request->attributes->set('request_id', $request_id);
            }

            $response = $next($request);

            if(config('everylogs.accept_client_hints', false)){
                $response->headers->set('Accept-CH', 'Sec-CH-UA-Platform-Version');
            }

            if($rid_enabled == true){
                $response->headers->set('X-Request-ID', $request_id);
            }

            return $response;
        }

        return $next($request);
    }


    /**
     * Handle the termination of the request and log relevant information.
     *
     * @param Request $request The incoming HTTP request.
     * @param Response $response The outgoing HTTP response.
     */
    public function terminate(Request $request, Response $response): void {

        if(!config('everylogs.enabled', true)){ return; }

        $ig_path = config('everylogs.ignore_paths', []);
        $ignore = is_string($ig_path) ? array_map('trim', explode(',', $ig_path)) : $ig_path;
        foreach($ignore as $pattern){
            if($request->is($pattern)){ return; }
        }

        try{

            $ip = $request->ip();
            $location = null; $geolocation = null;
            
            if(config('everylogs.ipinfo.enabled') == true){
                $new_ipinfo = New IPinfo();
                $lookup = $new_ipinfo->lookup($ip);
                if($lookup['status'] == 200){
                    if(isset($lookup['data'])){
                        $geolocation = $lookup['data'];
                        $location = data_get($lookup['data'], 'country') ?? data_get($lookup['data'], 'geo.country');
                    }
                }
            }

            $ua = $request->userAgent();

            $os = null; $device = null; $client_type = null; $client_name = null; $client_version = null;
            if(InstalledVersions::isInstalled('newgeode/detectagent')){
                $da = detect_agent($ua);
                
                $os = $da['os'];
                $device = $da['platform'];
                $client_type = $da['client']['type'];
                $client_name = $da['client']['name'];
                $client_version = $da['client']['version'];
            }

            $request_payload = config('everylogs.log_request_payload', false) ? $this->filteredRequestPayload($request) : null;
            $response_payload = null;
            if(config('everylogs.log_response_payload', false)){
                $response_content = $response->getContent();
                if(is_string($response_content)){
                    $decoded_response = json_decode($response_content, true);
                    if(is_array($decoded_response)){
                        $response_payload = $this->filteredResponsePayload($decoded_response);
                    }
                }
            }

            $data = [
                'request_id' => $request->attributes->get('request_id'),
                'causer_type' => $request->user() ? get_class($request->user()) : null,
                'causer_id' => $request->user()?->getAuthIdentifier(),

                'ip_address' => $ip,
                'os' => $os,
                'device' => $device,
                'client_type' => $client_type,
                'client_name' => $client_name,
                'client_version' => $client_version,
                'useragent' => $ua,

                'location' => $location,
                'geolocation' => $geolocation,

                'method' => $request->method(),
                'event' => $this->resolveEvent($request),
                'url' => $this->filteredURL($request),
                'path' => $this->safeLoggedPath($request),
                'route' => $request->route()?->getName(),
                'locale' => app()?->getLocale(),
                'time_zone' => config('app.timezone'),
                
                'status' => $response->getStatusCode(),
                'request_payload' => $request_payload,
                'response_payload' => $response_payload,
                'duration_ms' => defined('LARAVEL_START') ? round((microtime(true) - LARAVEL_START) * 1000, 2) : null,
                'memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            ];
            
            EVLModel::create($data);
            
        }catch(Throwable $e){
            Log::channel(config('everylogs.error_logs_config.channel', 'everylogs'))->error($e);
        }

    }

    /**
     * Get a safe request path for logging.
     *
     * Uses the Laravel route URI template instead of actual URL parameters.
     */
    protected function safeLoggedPath(Request $request): string {

        $route = $request->route();
        if($route){
            return '/' . ltrim($route->uri(), '/');
        }

        return '/[unmatched]';
    }

    /**
     * Filter the request URL to exclude sensitive query parameters.
     *
     * @param Request $request The incoming HTTP request.
     * @return string The filtered URL with sensitive query parameters removed.
     */
    protected function filteredURL(Request $request): string {

        $h_fields = config('everylogs.hidden_fields', []);

        $hidden_fields = is_string($h_fields) ? array_map('trim', explode(',', $h_fields)) : $h_fields;
        $hidden = array_map(fn ($field) => strtolower($field), $hidden_fields);

        // Filter sensitive query parameters.
        $query = $this->filterSensitiveFields($request->query(), $hidden);

        // Use route template instead of actual URL path.
        $baseURL = $request->getSchemeAndHttpHost().$this->safeLoggedPath($request);

        return $query ? $baseURL . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : $baseURL;
    }


    /**
     * Filter the request payload to exclude sensitive fields.
     *
     * @param Request $request The incoming HTTP request.
     * @return array|null The filtered payload or null if the request method is GET or HEAD.
     */
    protected function filteredRequestPayload(Request $request): ?array {

        if($request->isMethod('GET') || $request->isMethod('HEAD')){
            return null;
        }

        $h_fields = config('everylogs.hidden_fields', []);
        $hidden_fields = is_string($h_fields) ? array_map('trim', explode(',', $h_fields)) : $h_fields;
        $hidden = array_map(fn (string $field): string => strtolower($field), $hidden_fields);

        $input = $this->filterSensitiveFields($request->all(), $hidden);

        return empty($input) ? null : $input;
    }

    protected function filteredResponsePayload(array $response): ?array {

        $h_fields = config('everylogs.hidden_fields', []);
        $hidden_fields = is_string($h_fields) ? array_map('trim', explode(',', $h_fields)) : $h_fields;
        $hidden = array_map(fn (string $field): string => strtolower($field), $hidden_fields);

        $input = $this->filterSensitiveFields($response, $hidden);

        return empty($input) ? null : $input;
    }

    /**
     * Recursively filter sensitive fields from the provided data array.
     *
     * @param array $data The data array to filter.
     * @param array $hidden The list of sensitive fields to filter out.
     * @return array The filtered data array with sensitive fields masked.
     */
    protected function filterSensitiveFields(array $data, array $hidden): array {

        // Normalize field names.
        $normalize = static function ($key): string {
            return strtolower(
                preg_replace('/[^a-z0-9]/i', '', (string) $key)
            );
        };

        $normalizedHidden = array_map($normalize, $hidden);

        $sensitivePattern = '/(password|passwd|token|secret|authorization|apikey|privatekey|signingkey|encryptionkey|signature|otp|csrf|cookie|session|credential)/i';

        foreach($data as $key => $value){

            $normalizedKey = $normalize($key);

            // Check configured fields and common sensitive keywords.
            if(in_array($normalizedKey, $normalizedHidden, true) || preg_match($sensitivePattern, $normalizedKey)){
                $data[$key] = '**********';
                continue;
            }

            // Recursively filter nested arrays.
            if(is_array($value)){
                $data[$key] = $this->filterSensitiveFields($value, $hidden);
                continue;
            }

            // Never serialize arbitrary objects or uploaded files.
            if(is_object($value)){
                $data[$key] = '[OBJECT REDACTED]';
                continue;
            }

            // Avoid storing resource values.
            if(is_resource($value)){
                $data[$key] = '[RESOURCE REDACTED]';
            }
        }

        return $data;
    }


    /**
     * Resolve the event name based on the request's route action or method.
     *
     * @param Request $request The incoming HTTP request.
     * @return string The resolved event name.
     */
    protected function resolveEvent(Request $request): string {

        $route = $request->route();

        if($action = $route?->getActionMethod()){
            if($action !== 'Closure'){
                return str($action)->snake()->toString();
            }
        }

        if($name = $route?->getName()){
            return str($name)->afterLast('.')->snake()->toString();
        }

        return strtolower($request->method());
    }

}