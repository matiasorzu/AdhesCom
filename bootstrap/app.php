<?php

use App\Http\Middleware\DesactivarUsuarioInactivo;
use App\Http\Middleware\ExigirCambioPassword;
use App\Http\Middleware\VerificarRol;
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
        $middleware->alias([
            'rol' => VerificarRol::class,
        ]);

        // El túnel HTTPS (necesario para la cámara) corre en esta máquina y llega desde
        // localhost: solo se confía en sus encabezados X-Forwarded-*. No usar '*'.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->web(append: [
            DesactivarUsuarioInactivo::class,
            ExigirCambioPassword::class,
        ]);

        // Un usuario con sesión iniciada que entra a /login va a su panel.
        $middleware->redirectUsersTo('/panel');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
