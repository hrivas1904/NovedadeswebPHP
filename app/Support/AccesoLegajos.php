<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Decide si un usuario puede operar sobre los datos de un colaborador:
 *   - Administrador/a y Coordinador/a L2: todos
 *   - Coordinador/a: los de su área (users.area_id)
 *   - cualquiera: los propios
 */
class AccesoLegajos
{
    /**
     * @param string $tipo  qué identifica $valor: legajo, personal, tramo, puesto, novedad o comprobante
     */
    public static function puede(?User $user, string $tipo, mixed $valor): bool
    {
        if (!$user || $user->estado !== 'ACTIVO') {
            return false;
        }

        if (in_array($user->rol, ['Administrador/a', 'Coordinador/a L2'], true)) {
            return true;
        }

        if (!is_numeric($valor)) {
            return false;
        }

        $legajos = self::legajos($tipo, (int) $valor);

        if ($legajos === []) {
            return false;
        }

        foreach ($legajos as $legajo) {
            $esPropio = $user->legajo !== null && (int) $user->legajo === $legajo;
            $esDeSuArea = $user->rol === 'Coordinador/a' && self::enArea($legajo, (int) $user->area_id);

            if (!$esPropio && !$esDeSuArea) {
                return false;
            }
        }

        return true;
    }

    /** @return int[] legajos a los que pertenece el dato (vacío = no existe o no tiene legajo) */
    private static function legajos(string $tipo, int $id): array
    {
        $consulta = match ($tipo) {
            'legajo'      => null,
            'personal'    => DB::table('vinculosxpersonal')
                ->where('id_personal', $id)->whereNull('deleted_at')->select('legajo'),
            'tramo'       => DB::table('vinculos_dependencia as vd')
                ->join('vinculosxpersonal as v', 'v.id', '=', 'vd.id_vinculo')
                ->where('vd.id', $id)->select('v.legajo'),
            'puesto'      => DB::table('puestosxtramos as x')
                ->join('vinculos_dependencia as vd', 'vd.id', '=', 'x.id_tramo')
                ->join('vinculosxpersonal as v', 'v.id', '=', 'vd.id_vinculo')
                ->where('x.id', $id)->select('v.legajo'),
            'novedad'     => DB::table('novedadxempleados')
                ->where('ID_NXE', $id)->selectRaw('LEGAJO as legajo'),
            'comprobante' => DB::table('comprobantesxnovedad as cxn')
                ->join('novedadxempleados as ne', 'ne.ID_NXE', '=', 'cxn.id_novedad')
                ->where('cxn.id_comprobante', $id)->selectRaw('ne.LEGAJO as legajo'),
        };

        if ($consulta === null) {
            return [$id];
        }

        return $consulta->pluck('legajo')->filter()->map(fn ($l) => (int) $l)->unique()->values()->all();
    }

    /** Mismo criterio de vigencia que SP_VER_LEGAJO: puestos abiertos, o los del último tramo si está de baja. */
    private static function enArea(int $legajo, int $idArea): bool
    {
        if ($idArea <= 0) {
            return false;
        }

        $vinculos = DB::table('vinculosxpersonal')->where('legajo', $legajo)->whereNull('deleted_at');

        if ($vinculos->exists()) {
            return DB::table('vinculosxpersonal as v')
                ->join('vinculos_dependencia as vd', 'vd.id_vinculo', '=', 'v.id')
                ->join('puestosxtramos as x', 'x.id_tramo', '=', 'vd.id')
                ->where('v.legajo', $legajo)
                ->whereNull('v.deleted_at')
                ->whereNull('x.deleted_at')
                ->where('x.id_area', $idArea)
                ->where(fn ($q) => $q->whereNull('x.fecha_hasta')
                    ->orWhereRaw('x.fecha_hasta >= COALESCE(vd.fecha_hasta, ?)', [now()->toDateString()]))
                ->exists();
        }

        // Colaboradores que todavía están solo en la tabla vieja
        return DB::table('empleados')->where('LEGAJO', $legajo)->where('ID_AREA', $idArea)->exists();
    }
}
