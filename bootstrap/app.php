<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\DashboardPublicoMiddleware;
use App\Http\Middleware\VerificarAccesoLegajo;
use App\Http\Middleware\VerificarRol;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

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

        // Formulario de ingreso vencido (419): se muestra el login de nuevo, con un token válido.
        // No se redirige: si en otra pestaña quedó una sesión abierta, la redirección
        // entraría con ese usuario sin avisar.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || !$request->routeIs('login.post') || $request->expectsJson()) {
                return null;
            }

            $aviso = 'La página había vencido, ingresá de nuevo.';
            if ($usuario = $request->user()) {
                $aviso .= " En este navegador está abierta la sesión de {$usuario->username}: si ingresás con otro usuario, la reemplaza.";
            }

            return response(view('login.login')->withErrors(['username' => $aviso]), 419);
        });
    })->create();
