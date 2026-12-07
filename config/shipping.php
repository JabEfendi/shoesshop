<?php

/**
 * config/shipping.php
 * Konfigurasi pengiriman: provider tracking, kurir, tarif, asal kirim, dan sinkronisasi status.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Provider tracking aktif
    |--------------------------------------------------------------------------
    | manual      → resi diinput manual, status diubah lewat artisan/panel.
    |               Tidak ada panggilan API. Selalu aman sebagai default.
    | biteship    → isi BITESHIP_API_KEY (lihat class BiteshipProvider).
    | kiriminaja  → isi KIRIMINAJA_API_KEY (lihat class KiriminAjaProvider).
    */
    'provider' => env('SHIPPING_TRACKING_PROVIDER', 'manual'),

    // Kredensial tiap provider tracking pengiriman.
    'providers' => [
        'biteship' => [
            'api_key' => env('BITESHIP_API_KEY'),
            'base_url' => env('BITESHIP_BASE_URL', 'https://api.biteship.com'),
        ],
        'kiriminaja' => [
            'api_key' => env('KIRIMINAJA_API_KEY'),
            'base_url' => env('KIRIMINAJA_BASE_URL', 'https://tps.kiriminaja.com'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Kurir + deep-link pelacakan resmi
    |--------------------------------------------------------------------------
    | deep_link dipakai sebagai fallback kalau provider tidak aktif / API down,
    | sehingga customer tetap bisa melacak di situs kurir.
    */
    /*
    |--------------------------------------------------------------------------
    | Asal pengiriman & tarif
    |--------------------------------------------------------------------------
    | Biteship Rates butuh kode pos asal. Kalau API key kosong / API gagal,
    | fallback_rates dipakai supaya checkout tetap bisa diselesaikan.
    */
    'origin' => [
        'postal_code' => env('SHIPPING_ORIGIN_POSTAL_CODE', '16411'),
        'city' => env('SHIPPING_ORIGIN_CITY', 'Depok'),
        'address' => env('SHIPPING_ORIGIN_ADDRESS', 'Workshop SHOESHOP.ID, Depok'),
        'contact_name' => env('SHIPPING_ORIGIN_NAME', 'SHOESHOP.ID'),
        'contact_phone' => env('SHIPPING_ORIGIN_PHONE', '081200000000'),
    ],

    // Berat default (gram) bila produk tidak menyimpan berat.
    'default_weight_grams' => (int) env('SHIPPING_DEFAULT_WEIGHT_GRAMS', 1200),

    // Lama cache tarif ongkir dalam menit.
    'rate_cache_minutes' => (int) env('SHIPPING_RATE_CACHE_MINUTES', 15),

    // Kurir yang dimintakan tarifnya ke penyedia.
    'rate_couriers' => ['jne', 'sicepat', 'anteraja', 'idexpress', 'pos'],

    // Tarif cadangan bila API tarif gagal, agar checkout tetap bisa diselesaikan.
    'fallback_rates' => [
        'jne-regular' => ['name' => 'JNE Reguler', 'courier' => 'jne', 'service' => 'REG', 'etd' => '3-4 hari', 'price' => 18000],
        'anteraja-regular' => ['name' => 'AnterAja Reguler', 'courier' => 'anteraja', 'service' => 'REG', 'etd' => '2-3 hari', 'price' => 16000],
        'id-express' => ['name' => 'ID Express', 'courier' => 'id-express', 'service' => 'REG', 'etd' => '1-2 hari', 'price' => 28000],
        'sicepat-reg' => ['name' => 'SiCepat REG', 'courier' => 'sicepat', 'service' => 'REG', 'etd' => '2-3 hari', 'price' => 17000],
        'pos-reg' => ['name' => 'Pos Indonesia Reg', 'courier' => 'pos', 'service' => 'REG', 'etd' => '4-6 hari', 'price' => 13000],
    ],

    // Daftar kurir, deep-link pelacakan resmi, dan pemetaan status kurir ke status internal.
    'couriers' => [
        'jne' => [
            'name' => 'JNE',
            'deep_link' => 'https://www.jne.co.id/id/tracking/trace?awb=:resi',
            'status_map' => [
                'DELIVERED' => 'delivered',
                'RECEIVED' => 'delivered',
                'WITH DELIVERY COURIER' => 'out_for_delivery',
                'ON PROCESS' => 'in_transit',
                'TRANSIT' => 'in_transit',
                'PICKUP' => 'picked_up',
                'RETURN' => 'returned',
                'FAILED' => 'failed',
            ],
        ],
        'anteraja' => [
            'name' => 'AnterAja',
            'deep_link' => 'https://anteraja.id/tracking?awb=:resi',
            'status_map' => [],
        ],
        'id-express' => [
            'name' => 'ID Express',
            'deep_link' => 'https://www.idexpress.co.id/tracking?awb=:resi',
            'status_map' => [],
        ],
        'sicepat' => [
            'name' => 'SiCepat',
            'deep_link' => 'https://www.sicepat.com/tracking?awb=:resi',
            'status_map' => [
                'DELIVERED' => 'delivered',
                'ANTARAN' => 'out_for_delivery',
                'PROSES' => 'in_transit',
                'PICKUP' => 'picked_up',
            ],
        ],
        'pos' => [
            'name' => 'Pos Indonesia',
            'deep_link' => 'https://www.posindonesia.co.id/id/tracking?awb=:resi',
            'status_map' => [],
        ],
        'jnt' => [
            'name' => 'J&T Express',
            'deep_link' => 'https://www.jet.co.id/track?awb=:resi',
            'status_map' => [],
        ],
        'ninja' => [
            'name' => 'Ninja Xpress',
            'deep_link' => 'https://www.ninjaxpress.co/id-id/tracking?awb=:resi',
            'status_map' => [],
        ],
        'lion' => [
            'name' => 'Lion Parcel',
            'deep_link' => 'https://lionparcel.com/tracking?awb=:resi',
            'status_map' => [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sinkronisasi terjadwal
    |--------------------------------------------------------------------------
    | Tracking TIDAK dipanggil saat user membuka halaman. Scheduler yang
    | memperbarui DB, halaman hanya membaca dari DB (cache-friendly + hemat kuota).
    */
    'sync' => [
        'enabled' => (bool) env('SHIPPING_TRACKING_SYNC', false),
        'interval_minutes' => (int) env('SHIPPING_TRACKING_SYNC_INTERVAL', 60),
        'max_failures' => (int) env('SHIPPING_TRACKING_MAX_FAILURES', 5),
    ],
];
