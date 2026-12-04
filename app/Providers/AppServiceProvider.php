<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('login', function (Request $request): Limit {
            $email = $request->input('email');
            $normalizedEmail = is_string($email) ? Str::lower(trim($email)) : '';
            $sourceIp = $request->ip() ?? 'unknown';

            return Limit::perMinute(5)->by(hash('sha256', $normalizedEmail.'|'.$sourceIp));
        });

        RateLimiter::for('public-applications', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('student-activation-resend', function (Request $request): Limit {
            $applicationId = $request->route('internApplication');
            $applicationId = is_object($applicationId) && method_exists($applicationId, 'getKey')
                ? $applicationId->getKey()
                : $applicationId;

            return Limit::perMinute(3)->by(
                $request->user('web')?->getAuthIdentifier().'|'.$applicationId,
            );
        });

        RateLimiter::for('student-activation', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip() ?? 'unknown');
        });
    }
}
