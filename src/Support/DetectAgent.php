<?php 

namespace NewGeode\EveryLogs\Support;

use Illuminate\Support\Facades\Log;

class DetectAgent
{
    /**
     * List of operating systems and their corresponding regex patterns for detection.
     */
    protected static array $oss = [

        // Windows
        'Windows 10'    => '/Windows NT 10\.0/',
        'Windows 8.1'   => '/Windows NT 6\.3/',
        'Windows 8'     => '/Windows NT 6\.2/',
        'Windows 7'     => '/Windows NT 6\.1/',
        'Windows Vista' => '/Windows NT 6\.0/',
        'Windows XP'    => '/Windows NT 5\.1|Windows XP/',
        'Windows 2000'  => '/Windows NT 5\.0/',
        'Windows ME'    => '/Windows ME/',
        'Windows 98'    => '/Win98/',
        'Windows 95'    => '/Win95/',
        'Windows 3.11'  => '/Win16/',

        // Apple Mobile Devices
        'iPhone'        => '/iPhone/',
        'iPad'          => '/iPad/',
        'iPod'          => '/iPod/',

        // Apple Desktop
        'macOS'         => '/Macintosh|Mac OS X/',
        'Mac OS 9'      => '/Mac_PowerPC/',

        // Mobile OS
        'Android'       => '/Android/',
        'Chrome OS'     => '/CrOS/',
        'Ubuntu'        => '/Ubuntu/',
        'Linux'         => '/Linux/',
        'BlackBerry'    => '/BlackBerry|BB10/',
        'Mobile'        => '/Mobile/',

        // Others / fallback
        'Unix'          => '/X11/',
        'Unknown'       => '/.*/',
    ];

    /**
     * Detect the operating system from the user agent string.
     *
     * @param string $ua The user agent string.
     * @return string|null The detected operating system or 'Unknown' if not detected.
     */
    public static function detectOS(string $ua, ?string $platformVersion = null): ?string {

        if(preg_match('/Windows NT 10\.0/', $ua)){
            $platformVersion = trim((string) $platformVersion, '"');

            if(preg_match('/^([0-9]+)/', $platformVersion, $matches)){
                return (int)$matches[1] >= 13 ? 'Windows 11' : 'Windows 10';
            }

            return 'Windows 10/11';
        }

        foreach(self::$oss as $os => $pattern){
            if(preg_match($pattern, $ua)){
                if($os === 'Android'){
                    if(preg_match('/Android ([0-9.]+)/', $ua, $matches)){
                        $os .= ' ' . $matches[1];
                    }
                }elseif(in_array($os, ['iPhone', 'iPad', 'iPod'])){
                    if (preg_match('/OS ([0-9_]+)/', $ua, $matches)){
                        $os .= ' iOS ' . str_replace('_', '.', $matches[1]);
                    }
                }elseif($os === 'macOS'){
                    if(preg_match('/Mac OS X ([0-9_]+)/', $ua, $matches)){
                        $os .= ' ' . str_replace('_', '.', $matches[1]);
                    }
                }
                return $os;
            }
        }
        return 'Unknown';
    }

    /**
     * List of known bots and their corresponding regex patterns for detection.
     */
    protected static array $bots = [

        // Search Engines
        'Googlebot'            => 'Googlebot',
        'GoogleOther'          => 'GoogleOther',
        'Google-Inspection'    => 'Google-InspectionTool',
        'AdsBot'               => 'AdsBot-Google',
        'Mediapartners'        => 'Mediapartners-Google',
        'Bingbot'              => 'bingbot',
        'AdIdxBot'             => 'adidxbot',
        'Slurp'                => 'Yahoo! Slurp',
        'DuckDuckBot'          => 'DuckDuckBot',
        'Baiduspider'          => 'Baiduspider',
        'YandexBot'            => 'YandexBot',
        'YandexImages'         => 'YandexImages',
        'Sogou'                => 'Sogou',
        'Exabot'               => 'Exabot',
        'Qwantify'             => 'Qwantify',
        'PetalBot'             => 'PetalBot',
        'Applebot-Extended'    => 'Applebot-Extended',
        'Applebot'             => 'Applebot',
        'NaverBot'             => 'Yeti',
        'SeznamBot'            => 'SeznamBot',

        // AI Scrapers & LLM Crawlers
        'GPTBot'               => 'GPTBot',
        'ChatGPT-User'         => 'ChatGPT-User',
        'OAI-SearchBot'        => 'OAI-SearchBot',
        'ClaudeBot'            => 'ClaudeBot',
        'Claude-Web'           => 'Claude-Web',
        'Google-Extended'      => 'Google-Extended',
        'PerplexityBot'        => 'PerplexityBot',
        'Perplexity-User'      => 'Perplexity-User',
        'CCBot'                => 'CCBot',
        'Amazonbot'            => 'Amazonbot',
        'Bytespider'           => 'Bytespider',
        'Meta-ExternalAgent'   => 'Meta-ExternalAgent',
        'Meta-ExternalFetcher' => 'Meta-ExternalFetcher',
        'cohere-ai'            => 'cohere-ai',
        'Diffbot'              => 'Diffbot',
        'YouBot'               => 'YouBot',
        'MistralAI-User'       => 'MistralAI-User',

        // Social Media & Messaging Previews
        'Facebook'             => 'facebookexternalhit',
        'FacebookCatalog'      => 'facebookcatalog',
        'TwitterBot'           => 'Twitterbot',
        'LinkedInBot'          => 'LinkedInBot',
        'Slackbot'             => 'Slackbot(?:-LinkExpanding)?',
        'Discordbot'           => 'Discordbot',
        'WhatsApp'             => 'WhatsApp',
        'TelegramBot'          => 'TelegramBot',
        'Pinterestbot'         => 'Pinterestbot',
        'Snapchat'             => 'Snapchat',
        'SkypeUriPreview'      => 'SkypeUriPreview',
        'Viber'                => 'Viber',
        'Redditbot'            => 'redditbot',
        'Bluesky'              => 'Bluesky',
        'Mastodon'             => 'Mastodon',
        'Embedly'              => 'Embedly',
        'Iframely'             => 'Iframely',

        // SEO, Backlink & Marketing Tools
        'AhrefsBot'            => 'AhrefsBot',
        'SemrushBot'           => 'SemrushBot',
        'MJ12bot'              => 'MJ12bot',
        'DotBot'               => 'DotBot',
        'Rogerbot'             => 'rogerbot',
        'ScreamingFrog'        => 'Screaming Frog SEO Spider',
        'SEOkicks'             => 'SEOkicks',
        'BLEXBot'              => 'BLEXBot',
        'DataForSeoBot'        => 'DataForSeoBot',
        'Serpstatbot'          => 'serpstatbot',
        'SiteAuditBot'         => 'SiteAuditBot',
        'ZoominfoBot'          => 'ZoominfoBot',

        // Uptime, Monitoring & Feed Fetchers
        'UptimeRobot'          => 'UptimeRobot',
        'Pingdom'              => 'Pingdom(?:\.com_bot_version)?',
        'StatusCake'           => 'StatusCake',
        'Site24x7'             => 'Site24x7',
        'BetterUptime'         => 'Better Uptime',
        'GTmetrix'             => 'GTmetrix',
        'Lighthouse'           => 'Chrome-Lighthouse',
        'Feedfetcher'          => 'Feedfetcher-Google',
        'Feedly'               => 'Feedly',
        'Flipboard'            => 'Flipboard',
        'Archive.org'          => 'ia_archiver',
    ];


    /**
     * Detect if the user agent belongs to a known bot.
     *
     * @param string $ua The user agent string.
     * @return array The name of the detected bot or null if not detected.
     */
    public static function detectBot(string $ua): array {

        foreach(self::$bots as $name => $botPattern){
            $regex = '/'.$botPattern.'(?:[\/ _]([0-9]+(?:\.[0-9]+)*))?/i';
            if(preg_match($regex, $ua, $matches)){
                return [
                    'name' => $name,
                    'version' => !empty($matches[1]) ? $matches[1] : null,
                ];
            }
        }

        return [
            'name' => 'Unknown',
            'version' => null,
        ];
    }

    /**
     * List of known API clients and their corresponding regex patterns for detection.
     */
    protected static array $clients = [
        'Postman'         => '/PostmanRuntime\/([0-9.]+)/i',
        'Insomnia'        => '/Insomnia\/([0-9.]+)/i',
        'Thunder Client'  => '/Thunder Client(?:\/([0-9.]+))?/i', // Version isn't always sent
        'HTTPie'          => '/HTTPie\/([0-9.]+)/i',
        'cURL'            => '/curl\/([0-9.]+)/i',
        'Wget'            => '/Wget\/([0-9.]+)/i',
        'Python Requests' => '/python-requests\/([0-9.]+)/i',
        'Python urllib'   => '/Python-urllib\/([0-9.]+)/i',
        'Python aiohttp'  => '/aiohttp\/([0-9.]+)/i',
        'Python httpx'    => '/python-httpx\/([0-9.]+)/i',
        'Guzzle'          => '/GuzzleHttp\/([0-9.]+)/i',
        'Axios'           => '/axios\/([0-9.]+)/i',
        'Node Fetch'      => '/node-fetch(?:\/([0-9.]+))?/i',
        'Undici (Node)'   => '/undici(?:\/([0-9.]+))?/i',
        'Go HTTP Client'  => '/Go-http-client\/([0-9.]+)/i',
        'Java HTTP'       => '/Java\/([0-9._]+)/i', // Java often includes underscores (e.g., 1.8.0_291)
        'OkHttp'          => '/okhttp\/([0-9.]+)/i',
        'Ruby'            => '/Ruby(?:\/([0-9.]+))?/i',
        'HeadlessChrome'  => '/HeadlessChrome\/([0-9.]+)/i',
        'Puppeteer'       => '/Puppeteer\/([0-9.]+)/i',
        'Playwright'      => '/Playwright\/([0-9.]+)/i',
        'Scrapy'          => '/Scrapy\/([0-9.]+)/i',
    ];

    /**
     * Detect if the user agent belongs to a known API client.
     *
     * @param string $ua The user agent string.
     * @return array The name of the detected client or null if not detected.
     */
    public static function detectClient(string $ua): array {

        foreach(self::$clients as $name => $pattern){
            if(preg_match($pattern, $ua, $matches)){
                return [
                    'name' => $name,
                    'version' => !empty($matches[1]) ? $matches[1] : null,
                ];
            }
        }

        return [
            'name' => 'Unknown',
            'version' => null,
        ];
    }

    /**
     * List of known browsers and their corresponding regex patterns for detection.
     */
    protected static array $browserPatterns = [
        'Samsung Browser'   => '/SamsungBrowser\/([0-9\.]+)/i',
        'Edge'              => '/(?:Edg|EdgiOS|EdgA)\/([0-9\.]+)/i',
        'Opera'             => '/(?:OPR|OPiOS)\/([0-9\.]+)/i',
        'Brave'             => '/Brave\/([0-9\.]+)/i',
        'Vivaldi'           => '/Vivaldi\/([0-9\.]+)/i',
        'Chrome'            => '/(?:Chrome|CriOS)\/([0-9\.]+)/i',
        'Firefox'           => '/(?:Firefox|FxiOS)\/([0-9\.]+)/i',
        'Safari'            => '/Version\/([0-9\.]+).*Safari/i',
        'Internet Explorer' => '/(?:MSIE |rv:)([0-9\.]+)/i',
    ];

    /**
     * Detect the browser and its version from the user agent string.
     *
     * @param string $ua The user agent string.
     * @return array An associative array containing the browser name and version.
     */
    public static function detectBrowser(string $ua): array {
        foreach(self::$browserPatterns as $name => $pattern){
            if(preg_match($pattern, $ua, $match)){
                return [
                    'name' => $name,
                    'version' => $match[1] ?? null,
                ];
            }
        }

        return [
            'name' => 'Unknown',
            'version' => null,
        ];
    }


    /**
     * Detect the device type (desktop, tablet, mobile) from the user agent string.
     *
     * @param string $ua The user agent string.
     * @return string The detected device type: 'desktop', 'tablet', or 'mobile'.
     */
    public static function detectDeviceType(string $ua): string {

        if(preg_match('/ipad|tablet|playbook|kindle/i', $ua) || (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false)){
            return 'tablet';
        }

        if(preg_match('/mobile|iphone|ipod|android/i', $ua)){
            return 'mobile';
        }

        return 'desktop';
    }


    /**
     * Detect the request type based on the user agent string.
     *
     * @param string $ua The user agent string.
     * @return array An associative array containing the request type and name.
     */
    public static function detectRequestType(string $ua): array {

        $bot = self::detectBot($ua);
        if($bot['name'] != 'Unknown'){
            return [
                'type' => 'bot',
                'name' => $bot['name'],
                'version' => $bot['version'],
            ];
        }

        $client = self::detectClient($ua);
        if($client['name'] != 'Unknown'){
            return [
                'type' => 'api_client',
                'name' => $client['name'],
                'version' => $client['version'],
            ];
        }

        $browser = self::detectBrowser($ua);
        if($browser['name'] != 'Unknown'){ 
            return [
                'type' => 'browser',
                'name' => $browser['name'],
                'version' => $browser['version'],
            ];
        }

        return [
            'type' => 'unknown',
            'name' => 'Unknown',
            'version' => null,
        ];
    }

}