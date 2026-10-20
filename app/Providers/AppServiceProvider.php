<?php

namespace App\Providers;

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
        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // Resolve: X requests per minute per hashed IP.
        RateLimiter::for('resolve', function (Request $request) {
            $key = 'r:' . hash('sha256', (string) $request->ip());
            $limit = (int) config('douyin.rate_limit.resolve_per_minute', 10);

            return Limit::perMinute($limit)
                ->by($key)
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'ok'      => false,
                        'code'    => 'RATE_LIMITED',
                        'message' => 'Too many requests. Please wait a moment and try again.',
                    ], 429, $headers);
                });
        });

        // Download: Y requests per hour per hashed IP.
        RateLimiter::for('download', function (Request $request) {
            $key = 'd:' . hash('sha256', (string) $request->ip());
            $limit = (int) config('douyin.rate_limit.download_per_hour', 20);

            return Limit::perHour($limit)
                ->by($key)
                ->response(function (Request $request, array $headers) {
                    abort(429, 'Too many downloads. Please wait and try again.');
                });
        });
    }
}