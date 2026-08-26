<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        if ($this->shouldForceHttps()) {
            URL::forceScheme('https');
        }
    }

    private function shouldForceHttps(): bool
    {
        if (! str_starts_with((string) config('app.url'), 'https://')) {
            return false;
        }

        if ($this->app->runningInConsole()) {
            return false;
        }

        $host = request()->getHost();

        if ($host === 'localhost' || Str::startsWith($host, ['127.', '::1'])) {
            return false;
        }

        return true;
    }
}
