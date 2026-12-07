<?php

/**
 * config/database.php
 * Definisi koneksi database (sqlite/mysql), tabel migrasi, dan koneksi Redis.
 */

use Illuminate\Support\Str;

return [
    // Koneksi database default (diambil dari DB_CONNECTION).
    'default' => env('DB_CONNECTION', 'sqlite'),
    // Daftar koneksi database yang tersedia.
    'connections' => [
        // SQLite: database berbasis file, cocok untuk development/testing.
        'sqlite' => [
            'driver'                  => 'sqlite',
            'url'                     => env('DB_URL'),
            'database'                => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix'                  => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],
        // MySQL: koneksi database untuk produksi.
        'mysql' => [
            'driver'         => 'mysql',
            'url'            => env('DB_URL'),
            'host'           => env('DB_HOST', '127.0.0.1'),
            'port'           => env('DB_PORT', '3306'),
            'database'       => env('DB_DATABASE', 'shoesshop'),
            'username'       => env('DB_USERNAME', 'root'),
            'password'       => env('DB_PASSWORD', ''),
            'unix_socket'    => env('DB_SOCKET', ''),
            'charset'        => 'utf8mb4',
            'collation'      => 'utf8mb4_unicode_ci',
            'prefix'         => '',
            'prefix_indexes' => true,
            'strict'         => true,
            'engine'         => null,
        ],
    ],
    // Tabel internal pencatat migrasi yang sudah dijalankan.
    'migrations' => [
        'table'                  => 'migrations',
        'update_date_on_publish' => true,
    ],
    // Koneksi Redis untuk cache, queue, dan session.
    'redis' => [
        'client' => env('REDIS_CLIENT', 'phpredis'),
        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix'  => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
        ],
        'default' => [
            'url'      => env('REDIS_URL'),
            'host'     => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port'     => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],
    ],
];
