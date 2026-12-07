<?php

/**
 * config/auth.php
 * Pengaturan autentikasi: guard default, provider user, dan mekanisme reset password.
 */

use App\Models\User;

return [
    // Guard dan broker password default yang dipakai aplikasi.
    'defaults' => ['guard' => 'web', 'passwords' => 'users'],
    // Guard "web" memakai driver session.
    'guards' => ['web' => ['driver' => 'session', 'provider' => 'users']],
    // Provider user memakai Eloquent dengan model App\Models\User.
    'providers' => ['users' => ['driver' => 'eloquent', 'model' => User::class]],
    // Broker reset password: tabel token, masa berlaku, dan throttle (menit).
    'passwords' => ['users' => ['provider' => 'users', 'table' => 'password_reset_tokens', 'expire' => 60, 'throttle' => 60]],
    // Lama (detik) kredensial password tetap dianggap valid setelah login.
    'password_timeout' => 10800,
];
