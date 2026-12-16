<?php

namespace App\Http\Controllers\RRHH\Cronograma;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Módulo Cronograma de trabajo (fase 2).
 *
 * Toda la lectura y escritura pasa por los procedimientos SP_CRONOG_*.
 * Cada escritura registra su propia fila en log_transactions dentro del SP.
 *
 * Permisos:
 *  - Solo entran los roles de ROLES_ACCESO; el resto recibe 403.
 *  - Administrador/a: todas las áreas y la Configuración.
 *  - Coordinadores: solo el área del usuario (users.area_id), sin Configuración.
 *    Del personal de otras áreas reciben solo lo que la grilla necesita
 *    (sin fecha de nacimiento, género ni datos de contratación).
 */
class CronogramaController extends Controller implements HasMiddleware
{
    private const ROL_ADMIN = 'Administrador/a';

    /** Roles que pueden abrir el cronograma. */
    private const ROLES_ACCESO = ['Administrador/a', 'Coordinador/a', 'Coordinador/a L2'];

    /** Datos personales que solo se envían del personal de las áreas propias. */
    private const DATOS_RESERVADOS = ['nac', 'genero', 'titulo', 'convenio', 'coordinador', 'ingreso', 'prueba', 'egreso'];

    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                if (!in_array(Auth::user()?->rol, self::ROLES_ACCESO, true)) {
                    abort(403, 'No tenés acceso al cronograma de trabajo.');
                }

                return $next($request);
            }),
        ];
    }

    // ------------------------------------------------------------------
    // Pantalla y datos
    // ------------------------------------------------------------------

    public function index()
    {
        $user = Auth::user();

        return view('cronograma.index', [
            'esAdmin' => $this->esAdmin(),
            'usuario' => trim(collect([$user->name, $user->surname])
                ->filter(fn ($x) => $x !== null && $x !== '' && $x !== 'null')
                ->implode(' ')),
            'rol' => $user->rol,
        ]);
    }

    /** Catálogos y maestro de personal, en filas tal como salen de los SP. */
    public function datos(): JsonResponse
    {
        return $this->responder(function () {
            $areas = DB::select('CALL SP_CRONOG_AREAS_LISTAR()');
            $areaUsuario = Auth::user()->area_id;

            if (!$this->esAdmin()) {
                $areas = array_values(array_filter($areas, fn ($a) => (int) $a->id_area === (int) $areaUsuario));
            }

            return [
                'esAdmin' => $this->esAdmin(),
                'areasEditables' => array_map(fn ($a) => (int) $a->id_area, $areas),
                'areas' => DB::select('CALL SP_CRONOG_AREAS_LISTAR()'),
                'servicios' => DB::select('CALL SP_CRONOG_SERVICIOS_LISTAR()'),
                'turnos' => DB::select('CALL SP_CRONOG_TURNOS_LISTAR()'),
                'funciones' => DB::select('CALL SP_CRONOG_FUNCIONES_LISTAR()'),
                'conceptos' => DB::select('CALL SP_CRONOG_CONCEPTOS_LISTAR()'),
                'feriados' => DB::select('CALL SP_CRONOG_FERIADOS_LISTAR()'),
                'periodos' => DB::select('CALL SP_CRONOG_PERIODOS_LISTAR()'),
                'personal' => $this->personalVisible(array_map(fn ($a) => (int) $a->id_area, $areas)),
            ];
        });
    }

    public function periodos(): JsonResponse
    {
        return $this->responder(fn () => DB::select('CALL SP_CRONOG_PERIODOS_LISTAR()'));
    }

    /** Grilla de un período: todas las áreas, para controlar doble asignación entre áreas. */
    public function grilla(string $periodo): JsonResponse
    {
        $this->validarPeriodo($periodo);

        return $this->responder(fn () => DB::select('CALL SP_CRONOG_GRILLA_LISTAR(?)', [$periodo]));
    }

    // ------------------------------------------------------------------
    // Períodos
    // ------------------------------------------------------------------

    public function abrirPeriodo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'periodo' => 'required|date_format:Y-m',
            'copiar' => 'nullable|boolean',
        ]);

        return $this->escribir($request, 'SP_CRONOG_PERIODO_ABRIR(?,?,?,?,?)', [
            $data['periodo'], !empty($data['copiar']) ? 1 : 0,
        ], true);
    }

    public function abrirAnio(Request $request): JsonResponse
    {
        $this->soloAdmin();
        $data = $request->validate(['anio' => 'required|integer|min:2020|max:2100']);

        return $this->escribir($request, 'SP_CRONOG_PERIODO_ABRIR_ANIO(?,?,?,?)', [$data['anio']], true);
    }

    public function visiblePeriodo(Request $request, string $periodo): JsonResponse
    {
        $this->soloAdmin();
        $this->validarPeriodo($periodo);
        $data = $request->validate(['visible' => 'required|boolean']);

        return $this->escribir($request, 'SP_CRONOG_PERIODO_VISIBLE(?,?,?,?,?)', [$periodo, $data['visible'] ? 1 : 0]);
    }

    public function eliminarPeriodo(Request $request, string $periodo): JsonResponse
    {
        $this->soloAdmin();
        $this->validarPeriodo($periodo);

        return $this->escribir($request, 'SP_CRONOG_PERIODO_ELIMINAR(?,?,?,?)', [$periodo]);
    }

    // ------------------------------------------------------------------
    // Dotación y personas
    // ------------------------------------------------------------------

    public function guardarDotacion(Request $request): JsonResponse
    {
        $data = $request->validate($this->reglasUbicacion() + [
            'id_turno' => 'required|integer',
            'puestos' => 'required|integer|min:1|max:12',
            'dotacion_minima' => 'required|integer|min:0|max:12',
        ]);
        $this->validarArea((int) $data['id_area']);

        return $this->escribir($request, 'SP_CRONOG_DOTACION_GUARDAR(?,?,?,?,?,?,?,?,?)', [
            $data['periodo'], $data['id_area'], $data['id_servicio'] ?? null, $data['id_turno'],
            $data['puestos'], $data['dotacion_minima'],
        ], true);
    }

    public function asignarSlot(Request $request): JsonResponse
    {
        $data = $request->validate($this->reglasUbicacion() + [
            'id_turno' => 'required|integer',
            'posicion' => 'required|integer|min:1|max:12',
            'legajo' => 'required|integer',
            'rol' => 'required|in:titular,apoyo',
        ]);
        $this->validarArea((int) $data['id_area']);

        return $this->escribir($request, 'SP_CRONOG_SLOT_ASIGNAR(?,?,?,?,?,?,?,?,?,?)', [
            $data['periodo'], $data['id_area'], $data['id_servicio'] ?? null, $data['id_turno'],
            $data['posicion'], $data['legajo'], $data['rol'],
        ], true);
    }

    public function cambiarSlot(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['legajo' => 'required|integer']);
        $this->validarSlot($id);

        return $this->escribir($request, 'SP_CRONOG_SLOT_CAMBIAR(?,?,?,?,?)', [$id, $data['legajo']], true);
    }

    public function quitarSlot(Request $request, int $id): JsonResponse
    {
        $this->validarSlot($id);

        return $this->escribir($request, 'SP_CRONOG_SLOT_QUITAR(?,?,?,?)', [$id]);
    }

    public function rolSlot(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['rol' => 'required|in:titular,apoyo']);
        $this->validarSlot($id);

        return $this->escribir($request, 'SP_CRONOG_SLOT_ROL(?,?,?,?,?)', [$id, $data['rol']]);
    }

    public function moverSlot(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['direccion' => 'required|integer|in:-1,1']);
        $this->validarSlot($id);

        return $this->escribir($request, 'SP_CRONOG_SLOT_MOVER(?,?,?,?,?)', [$id, $data['direccion']]);
    }

    public function limpiarSlot(Request $request, int $id): JsonResponse
    {
        $this->validarSlot($id);

        return $this->escribir($request, 'SP_CRONOG_SLOT_LIMPIAR(?,?,?,?)', [$id]);
    }

    /** Uno o varios días de un slot: novedad, pincel, funciones, rotación o descansos. */
    public function guardarDias(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'dias' => 'required|array|min:1|max:31',
            'dias.*.d' => 'required|integer|min:1|max:31',
            'dias.*.c' => 'nullable|integer',
            'dias.*.f' => 'sometimes|array|max:20',
            'dias.*.f.*' => 'integer',
            'operacion' => 'required|in:PINCEL,NOVEDAD,FUNCION,ROTACION,DESCANSO',
            'detalle' => 'nullable|string|max:150',
        ]);
        $this->validarSlot($id);

        $dias = array_map(function ($x) {
            $o = ['d' => (int) $x['d'], 'c' => isset($x['c']) ? (int) $x['c'] : null];
            if (array_key_exists('f', $x)) {
                $o['f'] = array_values(array_map('intval', $x['f'] ?? []));
            }
            return $o;
        }, $data['dias']);

        return $this->escribir($request, 'SP_CRONOG_DIAS_GUARDAR(?,?,?,?,?,?,?)', [
            $id, json_encode($dias), $data['operacion'], $data['detalle'] ?? null,
        ]);
    }

    public function copiarMes(Request $request): JsonResponse
    {
        $data = $request->validate($this->reglasUbicacion() + ['con_francos' => 'required|boolean']);
        $this->validarArea((int) $data['id_area']);

        return $this->escribir($request, 'SP_CRONOG_COPIAR_MES(?,?,?,?,?,?,?)', [
            $data['periodo'], $data['id_area'], $data['id_servicio'] ?? null, $data['con_francos'] ? 1 : 0,
        ], true);
    }

    /** Deshacer: deja los turnos indicados como estaban antes del último cambio. */
    public function restaurar(Request $request): JsonResponse
    {
        $data = $request->validate($this->reglasUbicacion() + [
            'estado' => 'required|array|min:1|max:20',
            'estado.*.turno' => 'required|integer',
            'estado.*.puestos' => 'required|integer|min:1|max:12',
            'estado.*.dotacionMinima' => 'required|integer|min:0|max:12',
            'estado.*.slots' => 'present|array|max:12',
            'estado.*.slots.*.legajo' => 'required|integer',
            'estado.*.slots.*.rol' => 'required|in:titular,apoyo',
            'estado.*.slots.*.novedades' => 'present|array',
            'estado.*.slots.*.funciones' => 'present|array',
        ]);
        $this->validarArea((int) $data['id_area']);

        return $this->escribir($request, 'SP_CRONOG_TURNO_RESTAURAR(?,?,?,?,?,?,?)', [
            $data['periodo'], $data['id_area'], $data['id_servicio'] ?? null, json_encode($data['estado']),
        ]);
    }

    // ------------------------------------------------------------------
    // Configuración (solo administradores)
    // ------------------------------------------------------------------

    public function editarConcepto(Request $request, int $id): JsonResponse
    {
        $this->soloAdmin();
        $data = $request->validate([
            'campo' => 'required|in:familia,uso,cuenta_trabajado,cuenta_descanso,descuenta_regimen,genera_novedad,requiere_respaldo,frecuente',
            'valor' => 'required|string|max:20',
        ]);

        return $this->escribir($request, 'SP_CRONOG_CONCEPTO_EDITAR(?,?,?,?,?,?)', [$id, $data['campo'], $data['valor']]);
    }

    public function editarFeriado(Request $request, int $id): JsonResponse
    {
        $this->soloAdmin();
        $data = $request->validate([
            'campo' => 'required|in:caracter,verificado',
            'valor' => 'required|string|max:45',
        ]);

        return $this->escribir($request, 'SP_CRONOG_FERIADO_EDITAR(?,?,?,?,?,?)', [$id, $data['campo'], $data['valor']]);
    }

    // ------------------------------------------------------------------
    // Auxiliares
    // ------------------------------------------------------------------

    /**
     * Maestro de personal. Van todas las personas (para elegir apoyos de otras áreas y
     * detectar dobles asignaciones), pero a un coordinador no se le mandan los datos
     * personales de quienes no son de su área.
     */
    private function personalVisible(array $areasPropias): array
    {
        $personal = DB::select('CALL SP_CRONOG_PERSONAL_LISTAR()');
        if ($this->esAdmin()) {
            return $personal;
        }

        foreach ($personal as $p) {
            if (!in_array((int) $p->id_area, $areasPropias, true)) {
                foreach (self::DATOS_RESERVADOS as $campo) {
                    $p->{$campo} = null;
                }
            }
        }

        return $personal;
    }

    private function esAdmin(): bool
    {
        return Auth::user()?->rol === self::ROL_ADMIN;
    }

    private function soloAdmin(): void
    {
        if (!$this->esAdmin()) {
            abort(403, 'Solo un administrador puede modificar la configuración.');
        }
    }

    private function validarPeriodo(string $periodo): void
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            abort(422, 'Período inválido.');
        }
    }

    private function validarArea(int $idArea): void
    {
        if (!$this->esAdmin() && $idArea !== (int) Auth::user()->area_id) {
            abort(403, 'Solo podés modificar el cronograma de tu área.');
        }
    }

    private function validarSlot(int $id): void
    {
        $slot = DB::select('CALL SP_CRONOG_SLOT_UBICAR(?)', [$id])[0] ?? null;
        if (!$slot) {
            abort(422, 'El puesto ya no existe: recargá la pantalla.');
        }
        $this->validarArea((int) $slot->id_area);
    }

    private function reglasUbicacion(): array
    {
        return [
            'periodo' => 'required|date_format:Y-m',
            'id_area' => 'required|integer',
            'id_servicio' => 'nullable|integer',
        ];
    }

    /** Ejecuta un SP de escritura agregando usuario, IP y navegador. */
    private function escribir(Request $request, string $llamada, array $params, bool $devuelveFila = false): JsonResponse
    {
        return $this->responder(function () use ($request, $llamada, $params, $devuelveFila) {
            $params = array_merge($params, [Auth::id(), $request->ip(), mb_substr((string) $request->userAgent(), 0, 255)]);
            if ($devuelveFila) {
                return DB::select('CALL ' . $llamada, $params)[0] ?? null;
            }
            DB::statement('CALL ' . $llamada, $params);

            return null;
        });
    }

    /** Envuelve la respuesta: los SIGNAL de los SP llegan como 422 con su texto. */
    private function responder(callable $fn): JsonResponse
    {
        try {
            return response()->json(['ok' => true, 'data' => $fn()]);
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;
            $mensaje = $e->errorInfo[2] ?? null;
            if ($sqlState === '45000' && $mensaje) {
                return response()->json(['ok' => false, 'message' => $mensaje], 422);
            }
            Log::error('Cronograma: error de base', ['error' => $e->getMessage()]);

            return response()->json(['ok' => false, 'message' => 'No se pudo guardar el cambio. Recargá la pantalla e intentá de nuevo.'], 500);
        }
    }
}
