<?php

/**
 * config/payment.php
 * Konfigurasi pembayaran: gateway default, nominal DP, masa berlaku, mode demo, dan Midtrans.
 */

// Midtrans memisahkan Server Key (API) dan Signature Secret Key (webhook)
// sejak 28 Oktober 2026. Akun lama boleh fallback ke Server Key.
$midtransSignatureKeys = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('MIDTRANS_SIGNATURE_KEY', env('MIDTRANS_SERVER_KEY', '')))
)));

return [

    // Gateway pembayaran default yang dipakai aplikasi.
    'default' => env('PAYMENT_GATEWAY', 'midtrans'),

    // Persentase DP dari total pesanan.
    'dp_percent' => (int) env('PAYMENT_DP_PERCENT', 50),

    // Masa berlaku pembayaran dalam menit sebelum kedaluwarsa.
    'expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 1440),

    // Mode presentasi: pembayaran disimulasikan tanpa memanggil Midtrans.
    // Wajib dimatikan setelah demo selesai.
    'demo_enabled' => (bool) env('PAYMENT_DEMO_ENABLED', false),

    // Kredensial dan endpoint Midtrans (Snap untuk checkout, API untuk status).
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'signature_keys' => $midtransSignatureKeys,
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'snap_base_url' => env('MIDTRANS_SNAP_BASE_URL', 'https://app.sandbox.midtrans.com/snap/v1'),
        'api_base_url' => env('MIDTRANS_API_BASE_URL', 'https://api.sandbox.midtrans.com/v2'),
        // URL tujuan setelah pembayaran selesai, belum selesai, atau gagal.
        'callbacks' => [
            'finish' => env('MIDTRANS_FINISH_URL', '/sketch/account/orders?payment=finish'),
            'unfinish' => env('MIDTRANS_UNFINISH_URL', '/sketch/account/orders?payment=unfinish'),
            'error' => env('MIDTRANS_ERROR_URL', '/sketch/account/orders?payment=error'),
        ],
        // Metode pembayaran yang diaktifkan pada Midtrans Snap.
        'enabled_payments' => [
            'qris',
            'bca_va',
            'bni_va',
            'bri_va',
            'permata_va',
            'other_va',
        ],
    ],

];
