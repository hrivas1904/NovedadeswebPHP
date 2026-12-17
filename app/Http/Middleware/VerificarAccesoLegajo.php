<?php

namespace App\Http\Middleware;

use App\Support\AccesoLegajos;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso en rutas: ->middleware('legajo')                      usa el dato "legajo"
 *               ->middleware('legajo:novedad,idRegistro')   tipo de dato y nombre del campo
 * El campo se busca primero en la URL y después en lo que envía el formulario.
 */
class VerificarAccesoLegajo
{
    public function handle(Request $request, Closure $next, string $tipo = 'legajo', string $campo = 'legajo'): Response
    {
        $valor = $request->route($campo) ?? $request->input($campo);

        abort_unless(
            AccesoLegajos::puede($request->user(), $tipo, $valor),
            403,
            'No tenés acceso a los datos de este colaborador.'
        );

        return $next($request);
    }
}
