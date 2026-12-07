<?php

/**
 * app/Http/Middleware/PreventPrivateResponseCaching.php
 *
 * Middleware yang menambahkan header anti-cache pada respons yang berisi
 * data pribadi (pengguna login, keranjang, atau rute sensitif tertentu)
 * agar tidak tersimpan di cache bersama.
 */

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
    /**
     * Menandai respons sebagai no-store/private bila permintaan bersifat privat.
     *
     * @param  Request  $request  Permintaan yang masuk.
     * @param  Closure  $next  Lanjutan pipeline.
     * @return Response
     */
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
