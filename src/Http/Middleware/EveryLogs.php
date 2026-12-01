<?php

namespace NewGeode\EveryLogs\Http\Middleware;


use Illuminate\Http\Request;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

use Symfony\Component\HttpFoundation\Response;

use Closure;
use Throwable;

use NewGeode\EveryLogs\Support\IPinfo\IPinfo;
use NewGeode\EveryLogs\Support\DetectAgent;

use NewGeode\EveryLogs\Models\EveryLogs as EVLModel;


class EveryLogs
{

    /**
     * Handle an incoming request.
     *
     * @param Request $request The incoming HTTP request.
     * @param Closure $next The next middleware in the pipeline.
     * @return Response The HTTP response after processing the request.
     */
    public function handle(Request $request, Closure $next): Response {

        if(config('everylogs.enabled', true)){

            $rid_enabled = config('everylogs.log_request_id', true);

            if($rid_enabled == true){
                $incoming = $request->header('X-Request-ID');
                $request_id = ($incoming && Str::isUuid($incoming)) ? $incoming : (string) Str::uuid();
                
                $request->attributes->set('request_id', $request_id);
            }

            $response = $next($request);

            $response->headers->set('Accept-CH', 'Sec-CH-UA-Platform-Version');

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

        // Skip ignored paths (e.g., debugbar, telescope, health checks)
        foreach(config('everylogs.ignore_paths', []) as $pattern){
            if($request->is($pattern)){ return; }
        }

        try{

            $ip = $request->ip();
            $location = null;
            $geolocation = null;
            
            $new_ipinfo = New IPinfo();
            $lookup = $new_ipinfo->lookup($ip);
            if($lookup['status'] == 200){
                if(isset($lookup['data'])){
                    $geolocation = $lookup['data'];
                    $location = data_get($lookup['data'], 'country') ?? data_get($lookup['data'], 'geo.country');
                }
            }

            $ua = $request->userAgent();
            $uaForDetection = $ua ?? '';

            $os = DetectAgent::detectOS($uaForDetection, $request->header('Sec-CH-UA-Platform-Version'));
            $device = DetectAgent::detectDeviceType($uaForDetection);
            $client = DetectAgent::detectRequestType($uaForDetection);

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
                'client_type' => $client['type'],
                'client_name' => $client['name'],
                'client_version' => $client['version'],
                'useragent' => $ua,

                'location' => $location,
                'geolocation' => $geolocation,

                'method' => $request->method(),
                'event' => $this->resolveEvent($request),
                'url' => $this->filteredURL($request),
                'path' => $request->getPathInfo(),
                'route' => $request->route()->getName(),
                'locale' => app()->getLocale(),
                'time_zone' => config('app.timezone'),
                
                'status' => $response->getStatusCode(),
                'request_payload' => $request_payload,
                'response_payload' => $response_payload,
                'duration_ms' => defined('LARAVEL_START') ? round((microtime(true) - LARAVEL_START) * 1000, 2) : null,
                'memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            ];
            
            EVLModel::create($data);
            
        }catch(Throwable $e){ Log::error($e); }

    }

    /**
     * Filter the request URL to exclude sensitive query parameters.
     *
     * @param Request $request The incoming HTTP request.
     * @return string The filtered URL with sensitive query parameters removed.
     */
    protected function filteredURL(Request $request): string {

        $hidden = array_map(
            fn (string $field): string => strtolower($field),
            config('everylogs.hidden_fields', [])
        );

        $query = $this->filterSensitiveFields($request->query(), $hidden);
        $baseURL = $request->url();

        return $query ? $baseURL.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : $baseURL;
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

        $hidden = array_map(
            fn (string $field): string => strtolower($field), config('everylogs.hidden_fields', [])
        );

        $input = $this->filterSensitiveFields($request->all(), $hidden);

        return empty($input) ? null : $input;
    }

    protected function filteredResponsePayload(array $response): ?array {

        $hidden = array_map(
            fn (string $field): string => strtolower($field), config('everylogs.hidden_fields', [])
        );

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

        foreach($data as $key => $value){
            $normalizedKey = strtolower((string) $key);

            if(in_array($normalizedKey, $hidden, true)){
                $data[$key] = '**********';
                continue;
            }

            if(is_array($value)){
                $data[$key] = $this->filterSensitiveFields($value, $hidden);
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