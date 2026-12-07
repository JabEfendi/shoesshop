<?php

/**
 * app/Support/DemoMode.php
 * Gerbang tunggal untuk menentukan apakah mode pembayaran demo boleh aktif,
 * dengan pengaman agar tidak pernah menyala di production.
 */

namespace App\Support;

/**
 * Helper statis untuk mengecek status mode demo pembayaran.
 */
class DemoMode
{
    /**
     * Mode demo hanya boleh aktif di luar produksi, meskipun flag .env
     * tidak sengaja tertinggal menyala saat deploy.
     */
    public static function enabled(): bool
    {
        return config('payment.default') === 'demo'
            && (bool) config('payment.demo_enabled')
            && ! app()->environment('production');
    }
}
