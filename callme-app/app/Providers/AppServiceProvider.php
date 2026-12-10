<?php

namespace App\Providers;

use App\Models\StoreApiKey;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Orders API: per key and per visitor IP, to stop bots flooding the queue.
        RateLimiter::for('orders-api', function (Request $request) {
            $key = (string) $request->header('X-Api-Key', $request->bearerToken() ?? '');

            $customerIp = (string) $request->input('ip', '');

            return array_filter([
                Limit::perMinute(120)->by('key:'.hash('sha256', $key)),
                // The same customer IP sending many orders in a minute is a bot.
                $customerIp !== '' ? Limit::perMinute(5)->by('cip:'.$customerIp) : null,
            ]);
        });
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
