<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // User yang belum login langsung diarahkan ke Portal SSO
        $middleware->redirectGuestsTo(
            fn () => \App\Services\SsoService::portalLoginUrl() ?? route('login')
        );

        $middleware->alias([
            'user.access' => \App\Http\Middleware\CheckUserAccess::class,
            'remember' => \App\Http\Middleware\ExtendedRememberSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();