<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\PreventPrivateResponseCaching::class,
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
