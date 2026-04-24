<?php

namespace Arca\Satusehat;

use Illuminate\Support\ServiceProvider;
use Arca\Satusehat\SatusehatManager;

class SatusehatServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/satusehat.php',
            'satusehat'
        );

        $this->app->singleton('satusehat', function ($app) {
            return $app->make(SatusehatManager::class);
        });

    }

    public function boot()
    {
        $this->publishes([
            __DIR__ . '/../config/satusehat.php' => config_path('satusehat.php'),
        ], 'satusehat-config');
    }
}