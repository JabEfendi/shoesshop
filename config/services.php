<?php

/**
 * config/services.php
 * Kredensial dan pengaturan layanan pihak ketiga (contoh: Fonnte untuk WhatsApp).
 */
return [

    // Fonnte: layanan pengiriman pesan WhatsApp.
    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'url' => env('FONNTE_URL', 'https://api.fonnte.com/send'),
        // Nomor WA diisi pemesan sendiri; batasi agar tidak bisa dipakai spam.
        'max_per_day' => (int) env('FONNTE_MAX_PER_DAY', 10),
    ],

];
