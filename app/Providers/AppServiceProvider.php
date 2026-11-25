<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('newsletter', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip())->response(function (Request $request) {
                $message = 'Terlalu banyak percobaan. Coba lagi sebentar lagi.';

                return $request->expectsJson()
                    ? response()->json(['message' => $message], 429)
                    : back()->with('error', $message);
            });
        });

        RateLimiter::for('auth', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            $tooMany = function (Request $request) {
                $message = 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 429);
                }

                return back()->withErrors(['email' => $message])->with('error', $message);
            };

            // Dua lapis: per email (anti brute force akun) dan per IP
            // (anti password spraying lintas banyak email dari satu sumber).
            return [
                Limit::perMinute(5)->by($key)->response($tooMany),
                Limit::perMinute(20)->by('auth-ip|'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('cart', function (Request $request) {
            $message = 'Terlalu banyak permintaan keranjang. Coba lagi sebentar lagi.';

            return Limit::perMinute(20)->by('cart|'.$request->ip())->response(function (Request $request) use ($message) {
                return $request->expectsJson()
                    ? response()->json(['message' => $message], 429)
                    : back()->with('error', $message);
            });
        });
    }
}
