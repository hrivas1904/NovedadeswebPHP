<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controla que el usuario pueda acceder al legajo sobre el que opera la ruta
 * (Gate `acceder-legajo`: el propio, los de su área o todos, según el rol).
 *
 *   legajo:legajo,p_legajo          el parámetro p_legajo es el legajo
 *   legajo:familiar,idHijo          idHijo tiene que pertenecer al parámetro legajo
 *   legajo:solicitud,idSolicitud    legajo de la solicitud
 *   legajo:novedad,idRegistro       legajo de la novedad registrada (ID_NXE)
 *   legajo:comprobante,id           legajo de la novedad a la que está adjunto
 *
 * Está en la ruta y no en los controladores porque ahí los try/catch
 * convertirían el 403 en un error 500.
 */
class VerificarAccesoLegajo
{
    public function handle(Request $request, Closure $next, string $tipo, string $parametro): Response
    {
        // Quien ve todos los legajos no necesita que se busque de quién es el registro
        // (puede no tener uno: un comprobante suelto, un id inexistente).
        if (Gate::allows('acceder-legajo', 0)) {
            return $next($request);
        }

        $id = $this->entero($request, $parametro);

        $legajos = match ($tipo) {
            'legajo'      => [$id],
            'familiar'    => $this->legajoDelFamiliar($id, $this->entero($request, 'legajo')),
            'solicitud'   => DB::table('solicitudes')->where('id', $id)->pluck('legajo')->all(),
            'novedad'     => DB::table('novedadxempleados')->where('ID_NXE', $id)->pluck('LEGAJO')->all(),
            'comprobante' => DB::table('comprobantesxnovedad as cxn')
                ->join('novedadxempleados as nxe', 'nxe.ID_NXE', '=', 'cxn.id_novedad')
                ->where('cxn.id_comprobante', $id)->pluck('nxe.LEGAJO')->all(),
        };

        foreach ($legajos as $legajo) {
            if (Gate::allows('acceder-legajo', (int) $legajo)) {
                return $next($request);
            }
        }

        abort(403, 'No tenés acceso a este legajo.');
    }

    /** El valor de la URL manda sobre el de la consulta, igual que en el controlador. */
    private function entero(Request $request, string $parametro): int
    {
        $valor = $request->route($parametro) ?? $request->input($parametro);

        if (!is_scalar($valor) || !ctype_digit((string) $valor)) {
            abort(403, 'No tenés acceso a este legajo.');
        }

        return (int) $valor;
    }

    private function legajoDelFamiliar(int $idFamiliar, int $legajo): array
    {
        $pertenece = DB::table('familiaresxcolaborador as f')
            ->where('f.id', $idFamiliar)
            ->where(fn($q) => $q->where('f.legajo', $legajo)
                ->orWhereIn('f.id_personal', DB::table('vinculosxpersonal')->where('legajo', $legajo)->select('id_personal')))
            ->exists();

        return $pertenece ? [$legajo] : [];
    }
}
