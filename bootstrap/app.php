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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\ApplyWilayahScope::class,
        ]);
        
        // Trust proxies for HTTPS on shared hosting
        $middleware->trustProxies(at: [
            \App\Http\Middleware\TrustProxies::class,
        ]);
        
        // Middleware aliases
        $middleware->alias([
            'guest.redirect' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'qr.rate.limit' => \App\Http\Middleware\QRScanRateLimiter::class,
            'api.rate.limit' => \App\Http\Middleware\ApiRateLimiter::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
