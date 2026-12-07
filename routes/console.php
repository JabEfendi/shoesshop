<?php

/**
 * routes/console.php
 * Definisi command Artisan kustom dan jadwal scheduler.
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/** Command contoh: tampilkan kutipan penyemangat. */
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Sinkronisasi tracking pengiriman
|--------------------------------------------------------------------------
| Halaman order TIDAK memanggil API kurir. Scheduler ini yang memperbarui
| status di DB, jadi kuota provider hemat dan halaman tetap cepat.
| Aktifkan dengan SHIPPING_TRACKING_SYNC=true di .env.
|
| Wajib ada cron di server:
|   * * * * * cd /path-proyek && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('shipping:sync')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->when(fn () => (bool) config('shipping.sync.enabled'));
