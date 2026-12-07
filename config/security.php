<?php

/**
 * config/security.php
 * Pengaturan keamanan: paksa HTTPS, trusted proxy, dan kebijakan Content Security Policy.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | HTTPS paksa
    |--------------------------------------------------------------------------
    | Saat aktif, semua URL yang dihasilkan Laravel memakai https:// dan cookie
    | sesi ditandai Secure. Default menyala di production supaya cookie sesi
    | tidak pernah terkirim lewat koneksi HTTP biasa.
    */
    'force_https' => (bool) env('FORCE_HTTPS', env('APP_ENV', 'production') === 'production'),

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    | Isi IP/CIDR proxy (pisahkan dengan koma) atau "*" bila situs berada di
    | belakang reverse proxy/tunnel (ngrok, Cloudflare, load balancer). Tanpa
    | ini, $request->ip() berisi IP proxy sehingga rate limit per-IP menjadi
    | kuota global dan mudah dipakai untuk memblokir semua pengunjung.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    | Dinyalakan di production. Frontend memakai banyak inline style/script
    | (preloader, style JSX) sehingga 'unsafe-inline' masih diperlukan, tetapi
    | directive lain tetap membatasi asal script, koneksi, frame, dan form.
    */
    'csp_enabled' => (bool) env('SECURITY_CSP_ENABLED', env('APP_ENV', 'production') === 'production'),

    // Daftar directive CSP yang dikirim pada setiap response.
    'csp' => [
        "default-src 'self'",
        "base-uri 'self'",
        "object-src 'none'",
        "frame-ancestors 'self'",
        "form-action 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.bunny.net",
        "font-src 'self' data: https://fonts.bunny.net https://cdn.jsdelivr.net",
        "img-src 'self' data: blob: https:",
        "connect-src 'self' https:",
        "worker-src 'self' blob:",
        "media-src 'self' blob:",
    ],

];
