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
        // Lima percobaan masuk per menit, dihitung per email dan alamat internet.
        RateLimiter::for('masuk', function (Request $request) {
            $email = is_string($request->input('email')) ? $request->input('email') : '';

            // MySQL menganggap "é" sama dengan "e", jadi di sini juga disamakan.
            return Limit::perMinute(5)->by(Str::transliterate(Str::lower($email)).'|'.$request->ip());
        });
    }
}
