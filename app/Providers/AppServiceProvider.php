<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        $request = request();
        $forwardedProto = strtolower(trim(explode(
            ',',
            (string) $request->headers->get('x-forwarded-proto')
        )[0]));
        $host = strtolower($request->getHost());

        if (
            $request->isSecure()
            || $forwardedProto === 'https'
            || str_ends_with($host, '.trycloudflare.com')
            || app()->environment('production')
        ) {
            URL::forceScheme('https');
        }
    }
}
