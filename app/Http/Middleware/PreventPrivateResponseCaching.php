<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman/JSON yang berisi data pribadi (pesanan, alamat, profil, keranjang)
 * tidak boleh disimpan di cache browser/proxy bersama.
 */
class PreventPrivateResponseCaching
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isPrivate = $request->user() !== null
            || $request->session()->has('cart.items')
            || $request->is('auth/user', 'csrf-token');

        if ($isPrivate) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
