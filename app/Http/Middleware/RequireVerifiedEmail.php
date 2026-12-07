<?php

/**
 * app/Http/Middleware/RequireVerifiedEmail.php
 *
 * Middleware yang mewajibkan email terverifikasi sebelum mengakses rute
 * tertentu, bila fitur verifikasi email diaktifkan di konfigurasi.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi akses pada pengguna yang email-nya belum terverifikasi.
 */
class RequireVerifiedEmail
{
    /**
     * Mengarahkan pengguna dengan email belum terverifikasi ke halaman
     * pemberitahuan verifikasi (untuk JSON dikembalikan 403 + redirect).
     *
     * @param  Request  $request  Permintaan yang masuk.
     * @param  Closure  $next  Lanjutan pipeline.
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('shop.require_email_verification', false)) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user || $user->hasVerifiedEmail()) {
            return $next($request);
        }

        $message = 'Verifikasi email dulu sebelum melanjutkan. Cek inbox atau kirim ulang tautan verifikasi.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => ['email' => [$message]],
                'redirect' => route('verification.notice'),
            ], 403);
        }

        return redirect()->route('verification.notice')->with('status', 'verify-email');
    }
}
