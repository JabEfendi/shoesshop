<?php

/**
 * config/shop.php
 * Aturan operasional toko: batas pesanan aktif, kapasitas produksi harian, dan verifikasi email.
 */
return [
    // Batas jumlah pesanan aktif per akun. 0 = tanpa batas.
    'max_active_orders_per_user' => (int) env('SHOP_MAX_ACTIVE_ORDERS', 5),

    // Kuota total pesanan masuk per hari. 0 = tanpa batas.
    'daily_production_capacity' => (int) env('SHOP_DAILY_PRODUCTION_CAPACITY', 20),

    // Wajibkan verifikasi email sebelum checkout dan pembayaran.
    'require_email_verification' => (bool) env('SHOP_REQUIRE_EMAIL_VERIFICATION', false),
];
