<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // In production every generated URL (email links included) is rooted at APP_URL,
        // never at whatever host or port a request claims to come from.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config()->string('app.url'));
            URL::forceScheme('https');
        }
    }
}
