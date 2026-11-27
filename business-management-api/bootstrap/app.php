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
        $middleware->alias([
            'role'       => \App\Http\Middleware\RoleMiddleware::class,
            'company'    => \App\Http\Middleware\EnsureCompanyContext::class,
            'active'     => \App\Http\Middleware\EnsureAccountIsActive::class,
            'permission' => \App\Http\Middleware\EnsurePermission::class,
        ]);

        // Rate limiting usando cache driver por defecto (file/database, no Redis)
        // throttleWithRedis() requiere extensión PhpRedis que no está en XAMPP
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();