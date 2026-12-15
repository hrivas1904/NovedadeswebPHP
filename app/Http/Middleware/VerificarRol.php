<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permite la ruta solo a los roles indicados: rol:Administrador/a,Coordinador/a
 *
 * Va siempre después de `auth`. El mapeo completo rol → rutas está en
 * docs/permisos/mapeo-rol-rutas.md.
 */
class VerificarRol
{
    public const ADMIN   = 'rol:Administrador/a';
    public const COORD   = 'rol:Administrador/a,Coordinador/a,Coordinador/a L2';
    public const L2      = 'rol:Administrador/a,Coordinador/a L2';
    public const CALIDAD = 'rol:Administrador/a,Supervisor/a Calidad';

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!in_array($request->user()?->rol, $roles, true)) {
            abort(403, 'No tenés permiso para acceder a esta sección.');
        }

        return $next($request);
    }
}
