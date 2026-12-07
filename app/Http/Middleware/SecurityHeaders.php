<?php

/**
 * app/Http/Middleware/SecurityHeaders.php
 *
 * Middleware yang memasang header keamanan dasar (anti-sniffing, frame,
 * referrer, permissions, CSP opsional, dan HSTS) pada setiap respons.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk semua respons HTML/JSON.
 * CSP hanya dipasang saat diaktifkan (default: production) agar dev server
 * Vite (inline HMR script + websocket) tidak rusak.
 */
class SecurityHeaders
{
    /**
     * Menambahkan header keamanan standar ke respons (CSP hanya bila diaktifkan).
     *
     * @param  Request  $request  Permintaan yang masuk.
     * @param  Closure  $next  Lanjutan pipeline.
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        if (! $headers->has('X-Content-Type-Options')) {
            $headers->set('X-Content-Type-Options', 'nosniff');
        }

        if (! $headers->has('X-Frame-Options')) {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
        }

        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        if (! $headers->has('Permissions-Policy')) {
            $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        }

        if (config('security.csp_enabled', false) && ! $headers->has('Content-Security-Policy')) {
            $directives = array_filter((array) config('security.csp', []));

            if ($directives !== []) {
                $headers->set('Content-Security-Policy', implode('; ', $directives));
            }
        }

        if ($request->isSecure() && ! $headers->has('Strict-Transport-Security')) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
