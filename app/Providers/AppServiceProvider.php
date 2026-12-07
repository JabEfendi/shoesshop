<?php

/**
 * app/Providers/AppServiceProvider.php
 *
 * Provider aplikasi utama: mengamankan konfigurasi produksi (debug, HTTPS),
 * mengatur trusted proxies, serta mendaftarkan berbagai rate limiter
 * untuk endpoint rawan penyalahgunaan (newsletter, auth, keranjang, dll).
 */

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Menyiapkan keamanan runtime, trusted proxies, dan rate limiter aplikasi.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Menjalankan konfigurasi saat boot: memaksa mode aman di produksi,
     * HTTPS bila dikonfigurasi, mengatur trusted proxies, dan mendaftarkan
     * rate limiter per endpoint.
     */
    public function boot(): void
    {
        // Jangan pernah menampilkan stack trace / isi environment di production,
        // walau APP_DEBUG tertinggal `true` di .env server.
        if ($this->app->environment('production')) {
            config(['app.debug' => false]);
        }

        // Production di belakang HTTPS: paksa skema https untuk URL yang dibuat
        // Laravel dan tandai cookie sesi Secure agar tidak terkirim lewat HTTP.
        if (config('security.force_https')) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }

        // Di belakang proxy/tunnel (ngrok, Cloudflare, nginx) REMOTE_ADDR adalah
        // IP proxy; tanpa trusted proxies $request->ip() berisi IP proxy sehingga
        // rate limit per-IP jadi kuota global. Diset di sini karena boot() berjalan
        // setelah config dimuat (closure withMiddleware berjalan terlalu awal).
        // Default: proxy lokal saja.
        $trusted = config('security.trusted_proxies');

        if (blank($trusted)) {
            $trusted = ['127.0.0.1', '::1'];
        } elseif (is_string($trusted) && trim($trusted) !== '*') {
            $trusted = array_values(array_filter(array_map('trim', explode(',', $trusted))));
        }

        TrustProxies::at($trusted);
        TrustProxies::withHeaders(
            Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_PREFIX,
        );

        // IP asal request. Trusted proxies di atas membuat nilai ini benar walau
        // di belakang tunnel/reverse proxy.
        $ip = fn (Request $request): string => (string) $request->ip();

        $responder = fn (string $message) => function (Request $request) use ($message) {
            return $request->expectsJson()
                ? response()->json(['message' => $message], 429)
                : back()->with('error', $message);
        };

        RateLimiter::for('newsletter', fn (Request $request) => Limit::perMinute(3)
            ->by($ip($request))
            ->response($responder('Terlalu banyak percobaan. Coba lagi sebentar lagi.')));

        RateLimiter::for('auth', function (Request $request) use ($ip) {
            $key = Str::lower((string) $request->input('email')).'|'.$ip($request);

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
                Limit::perMinute(20)->by('auth-ip|'.$ip($request))->response($tooMany),
            ];
        });

        // Semua operasi keranjang (tambah, ubah jumlah, hapus).
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(20)
            ->by('cart|'.$ip($request))
            ->response($responder('Terlalu banyak permintaan keranjang. Coba lagi sebentar lagi.')));

        // Cek ongkir memanggil API eksternal (Biteship), batasi lebih ketat.
        RateLimiter::for('shipping-rates', fn (Request $request) => Limit::perMinute(15)
            ->by('rates|'.$ip($request))
            ->response($responder('Terlalu banyak cek ongkir. Tunggu sebentar lalu coba lagi.')));

        // Checkout: beberapa percobaan per menit sudah cukup untuk manusia.
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(6)
            ->by('checkout|'.$ip($request))
            ->response($responder('Terlalu banyak percobaan checkout. Tunggu sebentar lalu coba lagi.')));

        // Mulai pembayaran (DP/pelunasan), sinkronisasi status, dan pembatalan.
        RateLimiter::for('payments', fn (Request $request) => Limit::perMinute(12)
            ->by('payments|'.$ip($request))
            ->response($responder('Terlalu banyak permintaan pembayaran. Coba lagi sebentar lagi.')));

        // Tombol simulasi mode demo (hanya aktif saat demo, tetap dibatasi).
        RateLimiter::for('demo', fn (Request $request) => Limit::perMinute(30)
            ->by('demo|'.$ip($request))
            ->response($responder('Terlalu banyak permintaan simulasi. Coba lagi sebentar lagi.')));
    }
}
