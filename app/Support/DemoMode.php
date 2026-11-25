<?php

namespace App\Support;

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
