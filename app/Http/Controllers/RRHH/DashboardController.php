<?php

namespace App\Http\Controllers\RRHH;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Dashboard de RRHH — un solo endpoint (datos) sobre los SPs SP_DASH_*.
 * Devuelve KPIs del período, los del período anterior para comparar,
 * destacados, series para gráficos y la lista de áreas del filtro.
 */
class DashboardController extends Controller
{
    public function datos(Request $request)
    {
        [$desde, $hasta] = $this->rango($request);
        $idArea = $this->area($request);

        if ($desde && $hasta && $desde > $hasta) {
            return response()->json(['message' => 'La fecha Desde no puede ser posterior a Hasta.'], 422);
        }

        $anterior = $this->periodoAnterior($desde, $hasta);

        // Período actual
        $porTipo = $this->spFilas('SP_DASH_NOVEDADES_POR_TIPO', [$desde, $hasta, $idArea]);
        $porArea = $this->spFilas('SP_DASH_NOVEDADES_POR_AREA', [$desde, $hasta, $idArea]);
        $actual  = $this->kpisPeriodo($desde, $hasta, $idArea, $porTipo);

        // Período anterior (mismos KPIs)
        $previo = $anterior
            ? $this->kpisPeriodo(
                $anterior['desde'],
                $anterior['hasta'],
                $idArea,
                $this->spFilas('SP_DASH_NOVEDADES_POR_TIPO', [$anterior['desde'], $anterior['hasta'], $idArea])
            )
            : null;

        $kpis = [];
        foreach ($actual as $clave => $valor) {
            $kpis[$clave] = ['actual' => $valor, 'anterior' => $previo[$clave] ?? null];
        }

        // Fuera del rango: histórico y mes en curso
        $kpis['historico'] = $actual['_historico'];
        unset($kpis['_historico']);

        $kpis['novedadesMesActual'] = $this->sumarCantidad($this->spFilas('SP_DASH_NOVEDADES_POR_TIPO', [
            Carbon::today()->startOfMonth()->toDateString(),
            Carbon::today()->toDateString(),
            $idArea,
        ]));

        return response()->json([
            'periodo'    => ['desde' => $desde, 'hasta' => $hasta, 'id_area' => $idArea],
            'anterior'   => $anterior,
            'kpis'       => $kpis,
            'destacados' => [
                'novedadMasFrecuente'   => $porTipo[0] ?? null,
                'novedadMenosFrecuente' => $porTipo ? end($porTipo) : null,
                'areaMasNovedades'      => $porArea[0] ?? null,
                'areaMenosNovedades'    => $porArea ? end($porArea) : null,
            ],
            'graficos'   => [
                'porTipo'      => $porTipo,
                'porArea'      => $porArea,
                'porMes'       => $this->spFilas('SP_DASH_NOVEDADES_POR_MES', [$desde, $hasta, $idArea]),
                'topEmpleados' => $this->spFilas('SP_DASH_TOP_COLABORADORES', [$desde, $hasta, $idArea]),
                'adelantosMes' => $this->spFilas('SP_DASH_ADELANTOS_POR_MES', [$desde, $hasta]),
            ],
            'areas'      => $this->spFilas('SP_DASH_AREAS'),
        ]);
    }

    /* ------------------------------------------------------------------ */

    /** KPIs que dependen del rango; iguales para el período actual y el anterior. */
    private function kpisPeriodo(?string $desde, ?string $hasta, ?int $idArea, array $porTipo): array
    {
        $dotacion  = $this->spFila('SP_DASH_DOTACION', [$desde, $hasta, $idArea]);
        $adelantos = $this->spFila('SP_DASH_ADELANTOS', [$desde, $hasta]);

        return [
            'activos'           => $dotacion->activos ?? null,
            'altas'             => $dotacion->altas ?? null,
            'bajas'             => $dotacion->bajas ?? null,
            'rotacion'          => $dotacion->rotacion ?? null,
            'novedades'         => $this->sumarCantidad($porTipo),
            'adelantosCantidad' => $adelantos->cantidad ?? null,
            'adelantosMonto'    => $adelantos->monto ?? null,
            '_historico'        => $dotacion->historico ?? null,
        ];
    }

    private function sumarCantidad(array $filas): int
    {
        return (int) array_sum(array_map(fn($f) => (int) $f->cantidad, $filas));
    }

    /** Lee desde/hasta (Y-m-d). Vacío o inválido = null. */
    private function rango(Request $request): array
    {
        $leer = function ($valor) {
            if (!$valor) {
                return null;
            }
            $fecha = \DateTime::createFromFormat('Y-m-d', $valor);
            return ($fecha && $fecha->format('Y-m-d') === $valor) ? $valor : null;
        };

        return [$leer($request->query('desde')), $leer($request->query('hasta'))];
    }

    private function area(Request $request): ?int
    {
        $id = filter_var($request->query('id_area'), FILTER_VALIDATE_INT);
        return $id === false ? null : $id;
    }

    /**
     * Período anterior comparable.
     *  - Si el rango arranca el día 1, se corre la misma cantidad de meses
     *    (1–18 dic → 1–18 nov; mes completo → mes completo; año → mismo tramo del año anterior).
     *  - Si no, se corre la misma cantidad de días.
     * Sin las dos fechas no hay comparación.
     */
    private function periodoAnterior(?string $desde, ?string $hasta): ?array
    {
        if (!$desde || !$hasta) {
            return null;
        }

        $d = Carbon::parse($desde)->startOfDay();
        $h = Carbon::parse($hasta)->startOfDay();

        if ($d->day === 1) {
            $meses = ($h->year - $d->year) * 12 + ($h->month - $d->month) + 1;
            $finDeMes = $h->isSameDay($h->copy()->endOfMonth());

            $pd = $d->copy()->subMonthsNoOverflow($meses);
            $ph = $h->copy()->subMonthsNoOverflow($meses);
            if ($finDeMes) {
                $ph = $ph->endOfMonth()->startOfDay();
            }
        } else {
            $dias = (int) $d->diffInDays($h) + 1;
            $pd = $d->copy()->subDays($dias);
            $ph = $h->copy()->subDays($dias);
        }

        return ['desde' => $pd->toDateString(), 'hasta' => $ph->toDateString()];
    }

    /** Primera fila de un SP, o null si no hay filas o falla. */
    private function spFila(string $sp, array $params = []): ?object
    {
        return $this->spFilas($sp, $params)[0] ?? null;
    }

    /** Si un SP falla se loguea y devuelve vacío: el resto del dashboard sigue funcionando. */
    private function spFilas(string $sp, array $params = []): array
    {
        try {
            $marcadores = implode(', ', array_fill(0, count($params), '?'));
            return DB::select("CALL {$sp}({$marcadores})", $params);
        } catch (\Throwable $e) {
            Log::error("Dashboard RRHH - {$sp}: " . $e->getMessage());
            return [];
        }
    }
}
