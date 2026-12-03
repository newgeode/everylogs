<?php

namespace NewGeode\EveryLogs;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;

class EveryLogsServiceProvider extends ServiceProvider
{
    public function register(){

        /* Merge package config file. */
        $this->mergeConfigFrom(__DIR__.'/../config/everylogs.php', 'everylogs');
    }

    public function boot(){

        /* Publish package config file. */
        $this->publishes([
            __DIR__.'/../config/everylogs.php' => config_path('everylogs.php'),
        ], 'everylogs-publish-config');


        /* Load package migrations. */
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');


        /* Register everylogs middleware aliases. */
        app('router')->aliasMiddleware(
            'everylogs',
            \NewGeode\EveryLogs\Http\Middleware\EveryLogs::class
        );

        /* Automatically define the 'everylogs_ipinfo' cache store if it doesn't exist */
        $cache = config('everylogs.ipinfo.cache_config.default', 'everylogs_ipinfo');
        if(!Config::has('cache.stores.'.$cache)){
            Config::set('cache.stores.'.$cache, config('everylogs.ipinfo.cache_config.'.$cache));
        }

        /* Automatically define the 'everylogs' log channel if it doesn't exist */
        $channels = config('everylogs.error_logs_config.channel', 'everylogs');
        if(!Config::has('logging.channels.'.$channels)){
            Config::set('logging.channels.'.$channels, [
                'driver' => config('everylogs.error_logs_config.driver', 'single'),
                'path' => storage_path(config('everylogs.error_logs_config.path', 'logs/everylogs/everylogs.log')),
                'level' => config('everylogs.error_logs_config.level', 'debug'),
                'days' => (int) config('everylogs.error_logs_config.retention_days', 30),
            ]);
        }
        
    }
}