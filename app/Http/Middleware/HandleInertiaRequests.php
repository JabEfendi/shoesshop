<?php

/**
 * app/Http/Middleware/HandleInertiaRequests.php
 *
 * Middleware Inertia yang menentukan root view dan membagikan data global
 * (nama aplikasi, user terautentikasi, serta pesan flash) ke setiap halaman.
 */

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Mengatur berbagi data global untuk halaman Inertia.
 */
class HandleInertiaRequests extends Middleware
{
    /** Nama template Blade yang menjadi akar setiap halaman Inertia. */
    protected $rootView = 'app';

    /**
     * Menentukan versi aset saat ini untuk deteksi perubahan pada sisi klien.
     *
     * @param  Request  $request  Permintaan Inertia.
     * @return string|null
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Membagikan data global ke seluruh halaman Inertia: nama aplikasi,
     * data pengguna terautentikasi, dan pesan flash success/error.
     *
     * @param  Request  $request  Permintaan Inertia.
     * @return array Data global yang dibagikan.
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'appName' => config('app.name', 'ShoeShop'),
            'auth' => [
                'user' => fn () => $request->user()?->only('id', 'name', 'email', 'is_admin', 'email_verified_at'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
