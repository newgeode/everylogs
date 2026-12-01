<?php

namespace NewGeode\EveryLogs;

use Illuminate\Support\ServiceProvider;

class EveryLogsServiceProvider extends ServiceProvider
{
    public function register(){

        // Merge package config file.
        $this->mergeConfigFrom(__DIR__.'/../config/everylogs.php', 'everylogs');
    }

    public function boot(){

        // Publish package config file.
        $this->publishes([
            __DIR__.'/../config/everylogs.php' => config_path('everylogs.php'),
        ], 'everylogs-publish-config');


        // Load package migrations.
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');


        // Register everylogs middleware aliases.
        app('router')->aliasMiddleware(
            'everylogs',
            \NewGeode\EveryLogs\Http\Middleware\EveryLogs::class
        );
        
    }
}