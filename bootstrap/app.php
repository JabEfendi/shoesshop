<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Di belakang proxy/tunnel (ngrok, Cloudflare, nginx) REMOTE_ADDR adalah
        // IP proxy. Tanpa trustProxies, $request->ip() berisi IP proxy sehingga
        // rate limit per-IP jadi kuota global. Default: proxy lokal saja.
        $trusted = config('security.trusted_proxies');

        if (blank($trusted)) {
            $trusted = ['127.0.0.1', '::1'];
        } elseif (is_string($trusted) && trim($trusted) !== '*') {
            $trusted = array_values(array_filter(array_map('trim', explode(',', $trusted))));
        }

        $middleware->trustProxies(
            at: $trusted,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_PREFIX,
        );

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\PreventPrivateResponseCaching::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        $middleware->alias([
            'inertia' => \App\Http\Middleware\HandleInertiaRequests::class,
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'verified.shop' => \App\Http\Middleware\RequireVerifiedEmail::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'payments/midtrans/notification',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
