<?php

/**
 * bootstrap/app.php
 * Titik bootstrap aplikasi: routing, middleware, dan penanganan exception.
 */

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
/** Daftarkan rute web, command, dan endpoint health. */
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
/** Middleware stack web, alias rute, dan pengecualian CSRF. */
    ->withMiddleware(function (Middleware $middleware) {
        // Trusted proxies dikonfigurasi di AppServiceProvider::boot() karena
        // closure ini berjalan saat kernel di-resolve, sebelum config tersedia.
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\PreventPrivateResponseCaching::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        /** Alias middleware rute custom. */
        $middleware->alias([
            'inertia' => \App\Http\Middleware\HandleInertiaRequests::class,
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'verified.shop' => \App\Http\Middleware\RequireVerifiedEmail::class,
        ]);
        /** Webhook Midtrans tanpa CSRF (diverifikasi lewat signature). */
        $middleware->validateCsrfTokens(except: [
            'payments/midtrans/notification',
        ]);
    })
    /** Konfigurasi penanganan exception (belum diubah). */
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
