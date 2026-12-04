<?php

namespace App\Http\Controllers\Sistemas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Illuminate\Support\Facades\Log;
use App\Services\SSL\MonitoreoSSLService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;

class CertificadosController extends Controller
{
    public function index()
    {
        return view('sistemas.certificados');
    }

    public function obtenerMonitoreoSSL(Request $request)
    {
        try {
            $datos = DB::select(
                'CALL SP_OBTENER_MONITOREO_SSL(?, ?)',
                [
                    $request->input('buscador', ''),
                    $request->input('estado', '')
                ]
            );

            foreach ($datos as $item) {
                if ($item->ultima_verificacion) {
                    $item->ultima_verificacion = Carbon::parse(
                        $item->ultima_verificacion,
                        'UTC'
                    )
                        ->setTimezone('America/Argentina/Salta')
                        ->format('Y-m-d H:i:s');
                }
            }

            return response()->json([
                'success' => true,
                'data' => $datos
            ]);
        } catch (\Throwable $e) {

            Log::error('Error al obtener monitoreo SSL', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'data' => [],
                'message' => 'No fue posible obtener los certificados SSL.'
            ], 500);
        }
    }

    public function verificarCertificado(
        Request $request,
        MonitoreoSSLService $monitor
    ) {
        try {
            $request->validate([
                'id_sistema' => 'required|integer|exists:sistemas,id',
            ]);

            $resultado = $monitor->verificarSistema(
                (int) $request->id_sistema
            );

            return response()->json([
                'success' => $resultado['success'],
                'message' => $resultado['success']
                    ? 'Certificado verificado correctamente.'
                    : ($resultado['mensaje'] ?? 'No fue posible verificar el certificado.'),
                'data' => $resultado,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al verificar certificado SSL', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al verificar el certificado.',
            ], 500);
        }
    }

    public function obtenerEstadoMonitoreo()
    {
        try {
            $zonaHoraria = 'America/Argentina/Salta';

            // Última verificación, manual o automática.
            $ultimaVerificacion = DB::table('verificaciones_ssl')
                ->max('fecha_verificacion');

            // Última ejecución automática registrada.
            $ultimaEjecucion = DB::table('ssl_ejecuciones_automaticas')
                ->orderByDesc('id')
                ->first();

            $fechaUltimaVerificacion = $ultimaVerificacion
                ? Carbon::parse($ultimaVerificacion, 'UTC')
                ->setTimezone($zonaHoraria)
                ->format('d/m/Y H:i')
                : null;

            $estado = 'SIN_INICIAR';
            $texto = 'Monitoreo automático sin iniciar';

            if ($ultimaEjecucion) {
                $inicio = Carbon::parse(
                    $ultimaEjecucion->fecha_inicio,
                    'UTC'
                );

                $horasTranscurridas = $inicio->diffInHours(
                    Carbon::now('UTC')
                );

                if ($ultimaEjecucion->estado === 'EJECUTANDO') {
                    if ($inicio->lt(Carbon::now('UTC')->subHour())) {
                        $estado = 'ERROR';
                        $texto = 'Ejecución automática interrumpida';
                    } else {
                        $estado = 'EJECUTANDO';
                        $texto = 'Verificación automática en curso';
                    }
                } elseif ($horasTranscurridas > 26) {
                    $estado = 'INACTIVO';
                    $texto = 'Monitoreo automático demorado';
                } elseif ($ultimaEjecucion->estado === 'ERROR') {
                    $estado = 'ERROR';
                    $texto = 'Monitoreo automático con errores';
                } else {
                    $estado = 'ACTIVO';
                    $texto = 'Monitoreo automático activo';
                }
            }

            $registros = DB::select(
                'CALL SP_OBTENER_MONITOREO_SSL(?, ?)',
                ['', '']
            );

            $estados = collect($registros)->countBy('estado_ssl');

            $indicadores = [
                'vigentes' => $estados->get('VIGENTE', 0),
                'advertencias' => $estados->get('ADVERTENCIA', 0),
                'criticos' => $estados->get('CRITICO', 0),
                'vencidos' => $estados->get('VENCIDO', 0),
                'errores' => $estados->get('ERROR', 0),
                'sin_verificar' => $estados->get('SIN VERIFICAR', 0),
                'sin_certificado' => $estados->get('SIN CERTIFICADO', 0),
                'total' => count($registros),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'ultima_verificacion' => $fechaUltimaVerificacion,
                    'estado' => $estado,
                    'texto_estado' => $texto,
                    'ultima_ejecucion_automatica' => $ultimaEjecucion
                        ? Carbon::parse($ultimaEjecucion->fecha_inicio, 'UTC')
                        ->setTimezone($zonaHoraria)
                        ->format('d/m/Y H:i')
                        : null,
                    'total_sistemas' => $ultimaEjecucion->total_sistemas ?? 0,
                    'correctos' => $ultimaEjecucion->verificaciones_correctas ?? 0,
                    'errores' => $ultimaEjecucion->verificaciones_error ?? 0,
                    'indicadores' => $indicadores,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al obtener estado de monitoreo SSL', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible obtener el estado del monitoreo.',
            ], 500);
        }
    }

    public function verificarTodos()
    {
        try {
            $codigo = Artisan::call('ssl:verificar');

            return response()->json([
                'success' => $codigo === 0,
                'message' => $codigo === 0
                    ? 'Todos los certificados fueron verificados correctamente.'
                    : 'La verificación finalizó con uno o más errores.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en verificación SSL', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible completar la verificación.',
            ], 500);
        }
    }


    public function obtenerDetalleCertificado(Request $request)
    {
        try {
            $datos = $request->validate([
                'id_sistema' => 'required|integer|min:1',
            ]);

            $idSistema = (int) $datos['id_sistema'];

            $detalle = DB::select(
                'CALL SP_OBTENER_DETALLE_CERTIFICADO(?)',
                [$idSistema]
            );

            if (empty($detalle)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró el sistema.',
                ], 404);
            }

            $certificado = $detalle[0];

            // Últimas diez verificaciones.
            $historial = DB::table('verificaciones_ssl')
                ->where('id_sistema', $idSistema)
                ->orderByDesc('fecha_verificacion')
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            $zonaHoraria = 'America/Argentina/Salta';

            $convertirFecha = function ($fecha, $formato = 'd/m/Y H:i') use ($zonaHoraria) {
                return $fecha
                    ? Carbon::parse($fecha, 'UTC')
                    ->setTimezone($zonaHoraria)
                    ->format($formato)
                    : null;
            };

            // Fechas del certificado.
            $certificado->fecha_emision = $convertirFecha(
                $certificado->fecha_emision
            );

            $certificado->fecha_vencimiento = $convertirFecha(
                $certificado->fecha_vencimiento
            );

            $certificado->fecha_deteccion = $convertirFecha(
                $certificado->fecha_deteccion
            );

            $certificado->ultima_verificacion = $convertirFecha(
                $certificado->ultima_verificacion
            );

            // Historial.
            $historial = $historial->map(function ($item) use ($convertirFecha) {
                $item->fecha_verificacion = $convertirFecha(
                    $item->fecha_verificacion
                );

                return $item;
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'detalle' => $certificado,
                    'historial' => $historial,
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {

            Log::error('Error al obtener detalle SSL', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible obtener el detalle del certificado.',
            ], 500);
        }
    }


    public function nuevoSistema(
        Request $request,
        MonitoreoSSLService $monitor
    ) {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'dominio' => [
                'required',
                'string',
                'max:253',
                'regex:/^(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/',
            ],
            'puerto' => 'required|integer|between:1,65535',
        ]);

        $nombre = trim($datos['nombre']);
        $dominio = strtolower(trim($datos['dominio']));
        $puerto = (int) $datos['puerto'];

        // Utilizar la misma lista autorizada del verificador.
        $dominiosPermitidos = config(
            'ssl_monitor.allowed_domains',
            []
        );

        $autorizado = false;

        foreach ($dominiosPermitidos as $permitido) {
            $permitido = strtolower(trim($permitido));

            if ($permitido === '') {
                continue;
            }

            if (
                $dominio === $permitido ||
                str_ends_with($dominio, '.' . $permitido)
            ) {
                $autorizado = true;
                break;
            }
        }

        if (!$autorizado) {
            throw ValidationException::withMessages([
                'dominio' => 'El dominio no está autorizado para monitoreo.',
            ]);
        }

        // Restringir puertos según la política del monitor.
        $puertosPermitidos = [443, 84, 8081, 81];

        if (!in_array($puerto, $puertosPermitidos, true)) {
            throw ValidationException::withMessages([
                'puerto' => 'El puerto no está autorizado para monitoreo.',
            ]);
        }

        try {
            // Variables de salida del procedimiento.
            DB::statement('SET @p_msj = NULL, @p_idSistema = NULL');

            DB::statement(
                'CALL SP_NUEVO_SISTEMA(?, ?, ?, ?, ?, ?, @p_msj, @p_idSistema)',
                [
                    $nombre,
                    $dominio,
                    $puerto,
                    Auth::id(),
                    $request->ip(),
                    substr((string) $request->userAgent(), 0, 255),
                ]
            );

            $salida = DB::selectOne(
                'SELECT @p_msj AS mensaje, @p_idSistema AS id_sistema'
            );

            $idSistema = $salida->id_sistema ?? null;

            if (!$idSistema) {
                return response()->json([
                    'success' => false,
                    'message' => $salida->mensaje
                        ?? 'No fue posible registrar el sistema.',
                ], 422);
            }
        } catch (\Throwable $e) {
            Log::error('Error registrando sistema SSL', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al registrar el sistema.',
            ], 500);
        }

        // El sistema ya quedó registrado.
        // Su verificación no debe revertir el alta.
        try {
            $resultado = $monitor->verificarSistema(
                (int) $idSistema
            );

            $verificacionExitosa = $resultado['success']
                && (
                    $resultado['resultado']['resultado']
                    ?? null
                ) === 'CORRECTO';

            return response()->json([
                'success' => true,
                'id_sistema' => (int) $idSistema,
                'verificacion_exitosa' => $verificacionExitosa,
                'message' => $verificacionExitosa
                    ? 'Sistema registrado y certificado verificado correctamente.'
                    : 'Sistema registrado correctamente, pero la verificación SSL presentó un problema.',
                'verificacion' => $resultado,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en primera verificación SSL', [
                'id_sistema' => $idSistema,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => true,
                'id_sistema' => (int) $idSistema,
                'verificacion_exitosa' => false,
                'message' => 'Sistema registrado correctamente, pero no pudo completarse la primera verificación SSL.',
            ]);
        }
    }
}
