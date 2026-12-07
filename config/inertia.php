<?php

/**
 * config/inertia.php
 * Konfigurasi Inertia: middleware, lokasi halaman frontend, SSR, dan perilaku saat testing.
 */
return [
    // Middleware Inertia yang menangani share data antar halaman.
    'middleware' => [
        'class' => App\Http\Middleware\HandleInertiaRequests::class,
    ],
    // Direktori dan ekstensi file halaman Inertia (JS).
    'page_paths' => [
        resource_path('js/Pages'),
    ],
    'page_extensions' => ['js', 'jsx', 'ts', 'tsx'],
    // Server-Side Rendering: mengaktifkan SSR dan menunjuk endpoint renderer.
    'ssr' => [
        'enabled' => true,
        'url'     => 'http://127.0.0.1:13714/render',
        'bundle'  => base_path('public/build/ssr/ssr.js'),
    ],
    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [
            resource_path('js/Pages'),
        ],
        'page_extensions' => ['js', 'jsx', 'ts', 'tsx'],
    ],
];
