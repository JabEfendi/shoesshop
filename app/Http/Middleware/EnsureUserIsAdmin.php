<?php

/**
 * app/Http/Middleware/EnsureUserIsAdmin.php
 *
 * Middleware yang membatasi akses ke rute admin hanya untuk pengguna
 * dengan flag is_admin, melempar 403 bagi pengguna biasa.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi akses ke panel admin. Daftar admin dikelola lewat `php artisan admin:make`.
 */
class EnsureUserIsAdmin
{
    /**
     * Memastikan permintaan berasal dari admin terautentikasi sebelum lanjut.
     *
     * @param  Request  $request  Permintaan yang masuk.
     * @param  Closure  $next  Lanjutan pipeline.
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_admin) {
            abort(403, 'Halaman ini hanya untuk admin.');
        }

        return $next($request);
    }
}
