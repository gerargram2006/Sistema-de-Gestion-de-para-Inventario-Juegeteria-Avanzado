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
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias 'role' para proteger rutas por rol en routes/web.php (RBAC)
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);

        // Middlewares globales en cada peticion web:
        // 1) EnsureUserIsActive: expulsa al instante si la cuenta fue desactivada
        // 2) SecurityHeaders: inyecta 5 cabeceras defensivas (clickjacking, MIME, cache)
        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Si la peticion espera JSON (AJAX/fetch), responde errores en JSON limpio
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
