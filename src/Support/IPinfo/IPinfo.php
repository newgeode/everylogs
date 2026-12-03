<?php 

namespace NewGeode\EveryLogs\Support\IPinfo;

use Illuminate\Contracts\Cache\Repository;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\IpUtils;

use Carbon\Carbon;
use Throwable;

class IPinfo
{

    /**
     * Get the cache store instance based on the configured cache store in webguard.php.
     *
     * @return Repository
     */
    public function store(): Repository {
        return Cache::store(config('everylogs.ipinfo.cache_config.default', 'everylogs_ipinfo'));
    }

    /**
     * Check the configuration for the IPinfo service.
     *
     * @return array An associative array containing the status and error information.
     */
    public function checkAPIConfig(): array {

        $status = 200;
        $error = [
            'title' => 'Service Unavailable',
            'message' => 'IPinfo service is disable.',
        ];

        if(config('everylogs.ipinfo.enabled') === false){
            return [
                'status' => 503,
                'error' => $error,
            ];
        }
        
        if(empty(config('everylogs.ipinfo.token', ''))){
            $status = 401;
            $error['title'] = 'Unauthorized';
            $error['message'] = 'IPinfo API token is missing or not configured.';
        }

        $plan = config('everylogs.ipinfo.plan', '');
        if(empty($plan)){
            $status = 403;
            $error['title'] = 'Forbidden';
            $error['message'] = 'IPinfo API plan is missing or not configured.';
        }

        if(!in_array($plan, ['lite','core','plus','max','custom'])){
            $status = 403;
            $error['title'] = 'Forbidden';
            $error['message'] = 'Invalid IPinfo API plan configured. Supported plans: lite, core, plus, max, custom.';
        }

        return [
            'status' => $status,
            'error' => $error,
        ];
    }

    /**
     * Lookup details for an IP address using the IPinfo API.
     *
     * @param string|null $ip_address The IP address to lookup. If null, the client's IP will be used.
     * @return array An associative array containing the details of the IP address.
     */
    public function lookup(string|null $ip_address = null): array {

        $response = [];

        $check_config = $this->checkAPIConfig();

        if($check_config['status'] == 200){
            
            try{
                $ip = empty($ip_address) ? request()->ip() : $ip_address;

                if($this->isBogon($ip)){
                    $response['status'] = 200;
                    $response['data'] = [
                        "ip" => $ip,
                        "bogon" => true,
                    ];
                }else{

                    $token = config('everylogs.ipinfo.token', '');

                    $url = 'https://api.ipinfo.io';
                    switch(config('everylogs.ipinfo.plan', '')){
                        case 'lite': $url .= '/lite/'.$ip.'?token='.$token; break;
                        case 'core': case 'plus': case 'max': $url .= '/lookup/'.$ip.'?token='.$token; break;
                        case 'custom': $url = 'https://ipinfo.io/'.$ip.'?token='.$token; break;
                    }
                    
                    $send_response = true;
                    $store_in_cache = config('everylogs.ipinfo.store_in_cache', true);
                    if($store_in_cache == true){
                        $cacheData = $this->getCache($ip);
                        if(isset($cacheData['status']) && $cacheData['status'] == 200){
                            $send_response = false;
                            $response = $cacheData;
                        }
                    }

                    if($send_response == true){
                        $request = Http::connectTimeout((int)config('everylogs.ipinfo.connect_timeout', 2))->timeout((int)config('everylogs.ipinfo.timeout', 5))->get($url);
                        if($request->successful()){
                            $response['status'] = $request->status();
                            $response['data'] = $request->json();
                            if($store_in_cache == true){ $this->storeCache($ip, $response); }
                        }else{
                            $status = $request->status();

                            $response = [
                                'status' => $status,
                                'error' => [
                                    'title' => Response::$statusTexts[$status] ?? 'Error',
                                    'message' => $request->json('error.message', 'IPinfo lookup failed.'),
                                ],
                            ];
                        }
                    }

                }
            }catch(Throwable $e){
                $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
                $response['status'] = $status;
                $response['error'] = [
                    'title' =>  Response::$statusTexts[$status] ?? 'Error',
                    'message' => $e->getMessage(),
                ];
            }
        }else{ $response = $check_config; }

        if(isset($response['status']) && $response['status'] != 200){
            Log::channel(config('everylogs.error_logs_config.channel', 'everylogs'))->error('IPinfo API ', $response);
        }
        
        return $response;
    }

    /**
     * Get formatted details for an IP address.
     *
     * @return object An object containing the formatted details of the IP address.
     */
    public function getDetails(array $data) {

        return New Details(json_decode(json_encode($data)));        
    }
    
    /**
     * Check if an IP address is a bogon.
     *
     * @param string $ip The IP address to check
     * @return bool True if the IP address is a bogon, false otherwise
     */
    public function isBogon(string $ip): bool {

        return IpUtils::checkIp($ip, $this->bogonNetworks);
    }
    
    // List of bogon CIDRs.
    protected array $bogonNetworks = [
        "0.0.0.0/8",
        "10.0.0.0/8",
        "100.64.0.0/10",
        "127.0.0.0/8",
        "169.254.0.0/16",
        "172.16.0.0/12",
        "192.0.0.0/24",
        "192.0.2.0/24",
        "192.168.0.0/16",
        "198.18.0.0/15",
        "198.51.100.0/24",
        "203.0.113.0/24",
        "224.0.0.0/4",
        "240.0.0.0/4",
        "255.255.255.255/32",
        "::/128",
        "::1/128",
        "::ffff:0:0/96",
        "::/96",
        "100::/64",
        "2001:10::/28",
        "2001:db8::/32",
        "fc00::/7",
        "fe80::/10",
        "fec0::/10",
        "ff00::/8",
        "2002::/24",
        "2002:a00::/24",
        "2002:7f00::/24",
        "2002:a9fe::/32",
        "2002:ac10::/28",
        "2002:c000::/40",
        "2002:c000:200::/40",
        "2002:c0a8::/32",
        "2002:c612::/31",
        "2002:c633:6400::/40",
        "2002:cb00:7100::/40",
        "2002:e000::/20",
        "2002:f000::/20",
        "2002:ffff:ffff::/48",
        "2001::/40",
        "2001:0:a00::/40",
        "2001:0:7f00::/40",
        "2001:0:a9fe::/48",
        "2001:0:ac10::/44",
        "2001:0:c000::/56",
        "2001:0:c000:200::/56",
        "2001:0:c0a8::/48",
        "2001:0:c612::/47",
        "2001:0:c633:6400::/56",
        "2001:0:cb00:7100::/56",
        "2001:0:e000::/36",
        "2001:0:f000::/36",
        "2001:0:ffff:ffff::/64"
    ];

    /**
     * Get the next time IPinfo should be refreshed.
     * 
     * @return \Carbon\Carbon
     */
    public function getNextIpinfoRefreshTime(): Carbon {

        $nowUtc = now((string) config('everylogs.ipinfo.cache_config.cache_refresh.timezone', 'UTC'));
        $nextRefresh = $nowUtc->copy()->setTime(
            (int) config('everylogs.ipinfo.cache_config.cache_refresh.hour', 16),
            (int) config('everylogs.ipinfo.cache_config.cache_refresh.minute', 5),
            (int) config('everylogs.ipinfo.cache_config.cache_refresh.second', 0)
        );

        if($nowUtc->greaterThanOrEqualTo($nextRefresh)){
            $nextRefresh->addDay();
        }

        return $nextRefresh;
    }

    /**
     * Store IPinfo data in cache.
     *
     * @param string $ip The IP address.
     * @param array $data The IPinfo data.
     * @return void
     */
    public function storeCache(string $ip, array $data): void {

        $this->store()->put('everylogs:ipinfo:'.hash('sha256', $ip), $data, $this->getNextIpinfoRefreshTime());
    }

    /**
     * Get IPinfo data from cache.
     *
     * @param string $ip The IP address.
     * @return array|null
     */
    public function getCache(string $ip): ?array {
    
        return $this->store()->get('everylogs:ipinfo:'.hash('sha256', $ip));
    }
}