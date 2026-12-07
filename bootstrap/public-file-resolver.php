<?php

/**
 * bootstrap/public-file-resolver.php
 * Resolver file statis aman untuk router `php -S` (server.php).
 */

/*
 * Resolusi file statis yang aman untuk router `php -S` (server.php).
 *
 * Dipisah dari server.php supaya bisa diuji tanpa menyalakan server.
 * Fungsi mengembalikan path absolut file yang boleh disajikan, atau null.
 *
 * Aturan:
 *  - path di-resolve dengan realpath() (menangani ../, %2e%2e, dsb)
 *  - hasil wajib berada di dalam folder public/
 *  - file tersembunyi (.env, .git/...) dan source PHP tidak pernah disajikan
 */

/**
 * Resolusi satu URI ke path file publik yang aman.
 * Mengembalikan path absolut, atau null bila tidak boleh disajikan.
 */
return static function (string $publicDir, string $uri): ?string {
    $publicDir = realpath($publicDir);

    if ($publicDir === false) {
        return null;
    }

    if ($uri === '' || $uri === '/' || str_contains($uri, "\0")) {
        return null;
    }

    $candidate = realpath($publicDir . $uri);

    if ($candidate === false || ! is_file($candidate)) {
        return null;
    }

    $root = rtrim($publicDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    $inside = str_starts_with($candidate, $root);

    if (! $inside && DIRECTORY_SEPARATOR === '\\') {
        // Windows: realpath bisa mengembalikan huruf drive/huruf besar-kecil berbeda.
        $inside = stripos($candidate, $root) === 0;
    }

    if (! $inside) {
        return null;
    }

    $extension = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));

    if (in_array($extension, [
        'php', 'phtml', 'pht', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'inc',
    ], true)) {
        return null;
    }

    if (str_starts_with(basename($candidate), '.')) {
        return null;
    }

    return $candidate;
};
