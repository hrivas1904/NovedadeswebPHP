<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\DashboardPublicoMiddleware;
use App\Http\Middleware\VerificarAccesoLegajo;
use App\Http\Middleware\VerificarRol;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'dashboard.publico' => DashboardPublicoMiddleware::class,
            'rol' => VerificarRol::class,
            'legajo' => VerificarAccesoLegajo::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
