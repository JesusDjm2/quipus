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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // La API siempre responde JSON (también en errores), para que la interfaz
        // muestre un mensaje legible en lugar de "Unexpected token '<'".
        $exceptions->shouldRenderJsonWhen(
            static fn ($request) => $request->is('api/*') || $request->expectsJson()
        );
    })->create();
