<?php

namespace App\Http\Controllers\RRHH;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class DescriptivosController extends Controller
{
    public function index()
    {
        return view('personal.descriptivos');
    }

    public function miDescriptivo()
    {
        return view('personal.miDescriptivo');
    }

    public function estadisticas()
    {
        return view('descriptivos.estadisticas');
    }

    /** Tablero: una fila por puesto vigente (el SP limita al área del usuario si no es Administrador/a) */
    public function listarTablero(Request $request)
    {
        $request->validate(['periodo' => 'nullable|integer|between:2024,2100']);

        try {
            $filas = DB::select('CALL SP_DESCRIPTIVOS_TABLERO(?, ?)', [auth()->id(), $request->periodo]);
        } catch (QueryException $e) {
            Log::error('Tablero de descriptivos', ['user' => auth()->id(), 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo cargar el tablero.'], 500);
        }

        return response()->json(['data' => $filas]);
    }

    /** Excel con las filas que se ven en pantalla: el JS manda "tramo-puesto" en el orden de la tabla */
    public function exportarTablero(Request $request)
    {
        $request->validate([
            'periodo' => 'required|integer|between:2024,2100',
            'filas'   => ['required', 'string', 'regex:/^\d+-\d+(,\d+-\d+)*$/'],
        ]);

        // se vuelve a consultar el SP: del navegador solo se toman qué filas y en qué orden
        $porClave = collect(DB::select('CALL SP_DESCRIPTIVOS_TABLERO(?, ?)', [auth()->id(), $request->periodo]))
            ->keyBy(fn($f) => $f->id_tramo . '-' . ($f->id_puesto_tramo ?? 0));

        $filas = collect(explode(',', $request->filas))
            ->map(fn($clave) => $porClave->get($clave))
            ->filter()
            ->values();

        $fecha      = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '';
        $firmas     = ['FIRMADO' => 'Firmado', 'PENDIENTE' => 'Sin firmar'];
        $estadosDoc = ['PUBLICADO' => 'Publicado', 'VALIDADO' => 'Validado, sin publicar', 'BORRADOR' => 'En borrador'];

        $datos = $filas->map(function ($f) use ($fecha, $firmas, $estadosDoc) {
            $conPuesto = $f->situacion !== 'SIN_PUESTO';

            return [
                $f->legajo,
                $f->colaborador,
                $f->area,
                $f->servicio,
                $f->puesto ?? 'Sin puesto asignado',
                $conPuesto ? ($estadosDoc[$f->descriptivo_estado] ?? 'Sin descriptivo') : '',
                $f->version,
                $firmas[$f->situacion] ?? '',
                $fecha($f->fecha_firma),
                $f->edd_estado ? config("edd.estados.{$f->edd_estado}.label", $f->edd_estado) : ($conPuesto ? 'Sin generar' : ''),
                $f->evaluador ?? ($f->id_edd ? 'A definir' : ''),
                $f->evaluacion_final !== null ? (float) $f->evaluacion_final : null,
            ];
        })->all();

        $libro = new Spreadsheet();
        $hoja  = $libro->getActiveSheet();
        $hoja->setTitle('Descriptivos y EDD');

        $hoja->fromArray([
            'Legajo', 'Colaborador', 'Área', 'Servicio', 'Puesto', 'Descriptivo', 'Versión',
            'Firma', 'Fecha de firma', "EDD {$request->periodo}", 'Evaluador', 'Evaluación final',
        ], null, 'A1');

        if ($datos) {
            $hoja->fromArray($datos, null, 'A2', true);
        }

        $ultima = count($datos) + 1;
        $hoja->getStyle('A1:L1')->getFont()->setBold(true);
        $hoja->getStyle('A1:L1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE9ECEF');
        $hoja->getStyle("L2:L{$ultima}")->getNumberFormat()->setFormatCode('0.00');
        $hoja->setAutoFilter("A1:L{$ultima}");
        $hoja->freezePane('A2');
        foreach (range('A', 'L') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, 'tablero_descriptivos_' . now()->format('Ymd_Hi') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function obtenerDescriptivos(Request $request)
    {
        $p_id_area = $request->p_id_area;
        $p_estado = $request->p_estado;
        $p_solo_ultima = $request->p_solo_ultima;

        $descriptivos = DB::select('CALL SP_DESCRIPTIVOS_LISTAR(?, ?, ?, ?)', [
            auth()->id(),
            $request->p_id_area,
            $request->p_estado,
            $request->p_solo_ultima,
        ]);
        return response()->json(["data" => $descriptivos]);
    }

    public function verDetalleDescriptivo(Request $request)
    {
        $p_id_descriptivo = $request->p_id_descriptivo;

        $descriptivo = DB::select('CALL SP_VER_DESCRIPTIVO(?, ?)', [$request->p_id_descriptivo, auth()->id()]);
        $competencias = DB::select("call SP_VER_DESCRIPTIVO_COMPETENCIAS(?)", [$p_id_descriptivo]);
        return response()->json(["data" => $descriptivo[0], "competencias" => $competencias,]);
    }

    public function altaDescriptivo(Request $request)
    {
        $request->validate([
            'codigoPuesto'              => 'required|string|max:255',
            'nombrePuesto'              => 'required|string|max:512',
            'idArea'                    => 'required|integer',
            'idServicio'                => 'required|integer',
            'reportaA'                  => 'nullable|string|max:512',
            'supervisorDirecto'         => 'nullable|string|max:512',
            'supervisaA'                => 'nullable|string|max:512',
            'propositoPuesto'           => 'nullable|string',
            'tareas'                    => 'nullable|string',
            'relacionesInternas'        => 'nullable|string',
            'relacionesExternas'        => 'nullable|string',
            'formacion'                 => 'nullable|string',
            'experiencia'               => 'nullable|string',
            'conocimientos'             => 'nullable|string',
            'capacitacionContinua'      => 'nullable|string',
            'normasCalidad'             => 'nullable|string',
            'compromisoAmbiental'       => 'nullable|string',
            'seguridadSaludOcupacional' => 'nullable|string',
            'eticaConfidencialidad'     => 'nullable|string',
            'contribucion'              => 'nullable|string',
            'competenciaTipo.*'         => 'nullable|in:ORGANIZACIONAL,FUNCIONAL',
            'competenciaNombre.*'       => 'nullable|string|max:512',
            'competenciaDescripcion.*'  => 'nullable|string',
        ]);

        $audit = [auth()->id(), $request->ip(), substr((string) $request->userAgent(), 0, 512)];

        try {
            $idDescriptivo = DB::transaction(function () use ($request, $audit) {

                // 1) Cabecera
                DB::statement('CALL SP_ALTA_DESCRIPTIVO(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, @id_descriptivo)', [
                    $request->codigoPuesto,
                    $request->nombrePuesto,
                    $request->idArea,
                    $request->idServicio,
                    $request->reportaA,
                    $request->supervisorDirecto,
                    $request->supervisaA,
                    $request->propositoPuesto,
                    $request->tareas,
                    $request->relacionesInternas,
                    $request->relacionesExternas,
                    $request->formacion,
                    $request->experiencia,
                    $request->conocimientos,
                    $request->capacitacionContinua,
                    $request->normasCalidad,
                    $request->compromisoAmbiental,
                    $request->seguridadSaludOcupacional,
                    $request->eticaConfidencialidad,
                    $request->contribucion,
                    ...$audit,
                ]);
                $id = DB::selectOne('SELECT @id_descriptivo AS id')->id;

                // 2) Competencias (en el orden del formulario: genéricas y después específicas)
                $orden = 1;
                foreach ((array) $request->competenciaNombre as $i => $nombre) {
                    if (trim((string) $nombre) === '') continue;   // fila vacía: se ignora

                    DB::statement('CALL SP_ALTA_COMPETENCIA_DESCRIPTIVO(?,?,?,?,?)', [
                        $id,
                        $request->competenciaTipo[$i] ?? null,
                        $nombre,
                        $request->competenciaDescripcion[$i] ?? null,
                        $orden++,
                    ]);
                }

                return $id;
            });
        } catch (QueryException $e) {
            // SIGNAL 45000 = validación de negocio del SP
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Alta de descriptivo', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo guardar el descriptivo.'], 500);
        }

        return response()->json([
            'message' => 'Descriptivo creado como borrador.',
            'data'    => ['id_descriptivo' => $idDescriptivo],
        ]);
    }

    public function cambiarEstadoDescriptivo(Request $request)
    {
        $request->validate([
            'idDescriptivo' => 'required|integer',
            'accion'        => 'required|in:validar,devolver,publicar',
            'motivo'        => 'nullable|string|max:500',
        ]);

        $user = auth()->user();

        // si el descriptivo no es de su área (y no es admin), el SP no devuelve filas
        $desc = DB::select('CALL SP_VER_DESCRIPTIVO(?, ?)', [$request->idDescriptivo, $user->id]);
        if (empty($desc)) {
            return response()->json(['message' => 'El descriptivo no existe o no tenés acceso.'], 404);
        }

        // validar: admin o coordinador · devolver y publicar: solo admin
        $esAdmin       = $user->rol === 'Administrador/a';
        $esCoordinador = in_array($user->rol, ['Coordinador/a', 'Coordinador/a L2']);
        $puede = $request->accion === 'validar' ? ($esAdmin || $esCoordinador) : $esAdmin;

        if (!$puede) {
            return response()->json(['message' => 'No tenés permiso para esta acción.'], 403);
        }

        $audit = [$user->id, $request->ip(), substr((string) $request->userAgent(), 0, 512)];

        try {
            DB::transaction(function () use ($request, $audit) {
                switch ($request->accion) {
                    case 'validar':
                        DB::statement('CALL SP_VALIDAR_DESCRIPTIVO(?,?,?,?)', [$request->idDescriptivo, ...$audit]);
                        break;
                    case 'devolver':
                        DB::statement('CALL SP_DEVOLVER_DESCRIPTIVO(?,?,?,?,?)', [$request->idDescriptivo, $request->motivo, ...$audit]);
                        break;
                    case 'publicar':
                        DB::statement('CALL SP_PUBLICAR_DESCRIPTIVO(?,?,?,?)', [$request->idDescriptivo, ...$audit]);
                        break;
                }
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Cambio de estado de descriptivo', ['id' => $request->idDescriptivo, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo cambiar el estado del descriptivo.'], 500);
        }

        $textos = [
            'validar'  => 'Descriptivo validado.',
            'devolver' => 'Descriptivo devuelto a borrador.',
            'publicar' => 'Descriptivo publicado.',
        ];
        return response()->json(['message' => $textos[$request->accion]]);
    }

    public function verMiDescriptivo(Request $request)
    {
        $filas = collect(DB::select('CALL SP_MI_DESCRIPTIVO(?)', [auth()->id()]));

        // sin vínculo o sin ningún puesto asignado: una sola fila con la situación
        $puestos = $filas->filter(fn($f) => $f->id_puesto)->values();

        if ($puestos->isEmpty()) {
            return response()->json([
                'situacion' => $filas->first()->situacion ?? 'SIN_VINCULO',
                'puesto'    => null,
                'puestos'   => [],
            ]);
        }

        // puesto a mostrar: el pedido; si no, el primero pendiente; si no, el primero
        $sel = $puestos->firstWhere('id_puesto_tramo', (int) $request->query('id_puesto_tramo'))
            ?? $puestos->firstWhere('situacion', 'PENDIENTE')
            ?? $puestos->first();

        $lista = $puestos->map(fn($p) => [
            'id_puesto_tramo' => $p->id_puesto_tramo,
            'puesto'          => $p->puesto,
            'situacion'       => $p->situacion,
        ]);

        if (!$sel->id_descriptivo) {
            return response()->json([
                'situacion'       => $sel->situacion,
                'puesto'          => $sel->puesto,
                'id_puesto_tramo' => $sel->id_puesto_tramo,
                'puestos'         => $lista,
            ]);
        }

        $descriptivo  = DB::select('CALL SP_VER_DESCRIPTIVO(?, ?)', [$sel->id_descriptivo, auth()->id()]);
        $competencias = DB::select('CALL SP_VER_DESCRIPTIVO_COMPETENCIAS(?)', [$sel->id_descriptivo]);

        return response()->json([
            'situacion'       => $sel->situacion,
            'signed_at'       => $sel->signed_at,
            'id_puesto_tramo' => $sel->id_puesto_tramo,
            'puestos'         => $lista,
            'data'            => $descriptivo[0] ?? null,
            'competencias'    => $competencias,
        ]);
    }

    public function aceptarMiDescriptivo(Request $request)
    {
        $request->validate(['idDescriptivo' => 'required|integer']);

        try {
            DB::transaction(function () use ($request) {
                DB::statement('CALL SP_ACEPTAR_DESCRIPTIVO(?, ?, ?, ?)', [
                    auth()->id(),
                    $request->idDescriptivo,
                    $request->ip(),
                    substr((string) $request->userAgent(), 0, 512),
                ]);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Aceptar descriptivo', ['user' => auth()->id(), 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo registrar la aceptación.'], 500);
        }

        return response()->json(['message' => 'Aceptaste tu descriptivo de puesto.']);
    }

    public function editarDescriptivo(Request $request)
    {
        if (!in_array(auth()->user()->rol, ['Administrador/a', 'Coordinador/a', 'Coordinador/a L2'])) {
            return response()->json(['message' => 'No tenés permiso para editar descriptivos.'], 403);
        }

        $request->validate([
            'idDescriptivo'             => 'required|integer',
            'nombrePuesto'              => 'nullable|string|max:512',
            'idArea'                    => 'required|integer',
            'idServicio'                => 'required|integer',
            'reportaA'                  => 'nullable|string|max:512',
            'supervisorDirecto'         => 'nullable|string|max:512',
            'supervisaA'                => 'nullable|string|max:512',
            'propositoPuesto'           => 'nullable|string',
            'tareas'                    => 'nullable|string',
            'relacionesInternas'        => 'nullable|string',
            'relacionesExternas'        => 'nullable|string',
            'formacion'                 => 'nullable|string',
            'experiencia'               => 'nullable|string',
            'conocimientos'             => 'nullable|string',
            'capacitacionContinua'      => 'nullable|string',
            'normasCalidad'             => 'nullable|string',
            'compromisoAmbiental'       => 'nullable|string',
            'seguridadSaludOcupacional' => 'nullable|string',
            'eticaConfidencialidad'     => 'nullable|string',
            'contribucion'              => 'nullable|string',
            'competenciaTipo.*'         => 'nullable|in:ORGANIZACIONAL,FUNCIONAL',
            'competenciaNombre.*'       => 'nullable|string|max:512',
            'competenciaDescripcion.*'  => 'nullable|string',
        ]);

        $id    = (int) $request->idDescriptivo;
        $audit = [auth()->id(), $request->ip(), substr((string) $request->userAgent(), 0, 512)];

        try {
            DB::transaction(function () use ($request, $id, $audit) {

                DB::statement('CALL SP_EDITAR_DESCRIPTIVO(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                    $id,
                    $request->nombrePuesto,
                    $request->idArea,
                    $request->idServicio,
                    $request->reportaA,
                    $request->supervisorDirecto,
                    $request->supervisaA,
                    $request->propositoPuesto,
                    $request->tareas,
                    $request->relacionesInternas,
                    $request->relacionesExternas,
                    $request->formacion,
                    $request->experiencia,
                    $request->conocimientos,
                    $request->capacitacionContinua,
                    $request->normasCalidad,
                    $request->compromisoAmbiental,
                    $request->seguridadSaludOcupacional,
                    $request->eticaConfidencialidad,
                    $request->contribucion,
                    ...$audit,
                ]);

                // competencias: se reemplazan por las del formulario
                DB::statement('CALL SP_LIMPIAR_COMPETENCIAS_DESCRIPTIVO(?)', [$id]);

                $orden = 1;
                foreach ((array) $request->competenciaNombre as $i => $nombre) {
                    if (trim((string) $nombre) === '') continue;

                    DB::statement('CALL SP_ALTA_COMPETENCIA_DESCRIPTIVO(?,?,?,?,?)', [
                        $id,
                        $request->competenciaTipo[$i] ?? null,
                        $nombre,
                        $request->competenciaDescripcion[$i] ?? null,
                        $orden++,
                    ]);
                }
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Edición de descriptivo', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo guardar el borrador.'], 500);
        }

        return response()->json(['message' => 'Borrador guardado.', 'data' => ['id_descriptivo' => $id]]);
    }

    public function eliminarDescriptivo(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|min:1',
        ]);

        try {
            DB::transaction(function () use ($request) {
                DB::statement('CALL SP_ELIMINAR_DESCRIPTIVO(?, ?, ?, ?)', [
                    $request->id,
                    auth()->id(),
                    $request->ip(),
                    substr((string) $request->userAgent(), 0, 512),
                ]);
            });

            return response()->json(['message' => 'Descriptivo eliminado.']);
        } catch (\Illuminate\Database\QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('eliminarDescriptivo: ' . $e->getMessage());
            return response()->json(['message' => 'No se pudo eliminar el descriptivo.'], 500);
        }
    }

    public function exportarDescriptivos(Request $request)
    {
        $area       = $request->filled('area') ? (int) $request->input('area') : null;
        $estado     = $request->input('estado') ?: null;
        $soloUltima = $request->input('solo_ultima', '1') === '0' ? 0 : 1;

        // el SP limita al área del usuario si no es Administrador/a
        $filas = DB::select('CALL SP_DESCRIPTIVOS_LISTAR(?, ?, ?, ?)', [auth()->id(), $area, $estado, $soloUltima]);

        $libro = new Spreadsheet();
        $hoja  = $libro->getActiveSheet();
        $hoja->setTitle('Descriptivos');

        $hoja->fromArray(
            ['Puesto', 'Código', 'Área', 'Versión', 'Estado', 'Versión vigente', 'Creado', 'Actualizado', 'Publicado'],
            null,
            'A1'
        );

        $fecha = fn($v) => $v ? Carbon::parse($v)->format('d/m/Y') : '';

        $datos = array_map(fn($f) => [
            $f->nombre_puesto,
            $f->codigo_puesto,
            $f->area,
            (int) $f->version,
            $f->estado,
            $f->version_vigente ? (int) $f->version_vigente : '',
            $fecha($f->created_at),
            $fecha($f->updated_at),
            $fecha($f->published_at),
        ], $filas);

        if ($datos) {
            $hoja->fromArray($datos, null, 'A2');
        }

        $ultima = count($datos) + 1;
        $hoja->getStyle('A1:I1')->getFont()->setBold(true);
        $hoja->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE9ECEF');
        $hoja->setAutoFilter("A1:I{$ultima}");
        $hoja->freezePane('A2');
        foreach (range('A', 'I') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }

        $nombre = 'descriptivos_' . now()->format('Ymd_Hi') . '.xlsx';

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportarDescriptivoPdf($id)
    {
        // SP_VER_DESCRIPTIVO ya controla el acceso: si no puede verlo, no devuelve filas
        $d = DB::select('CALL SP_VER_DESCRIPTIVO(?, ?)', [(int) $id, auth()->id()])[0] ?? null;
        abort_unless($d, 404);

        $competencias = DB::select('CALL SP_VER_DESCRIPTIVO_COMPETENCIAS(?)', [(int) $id]);

        $pdf = Pdf::loadView('descriptivos.pdf', compact('d', 'competencias'))->setPaper('a4');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();
        $dompdf->getCanvas()->page_text(
            500,
            810,
            'Página {PAGE_NUM} de {PAGE_COUNT}',
            null,
            8,
            [0.4, 0.4, 0.4]
        );

        $nombre = 'descriptivo_' . $d->codigo_puesto . '_v' . $d->version . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
        ]);
    }

    public function generarNuevaVersionDescriptivo(Request $request)
    {
        $request->validate([
            'id_descriptivo' => 'required|integer',
            'motivo'         => 'required|string|max:500',
        ]);

        try {
            $idNuevo = DB::transaction(function () use ($request) {
                DB::statement('CALL SP_NUEVA_VERSION_DESCRIPTIVO(?, ?, ?, ?, ?, @id_nuevo)', [
                    $request->id_descriptivo,
                    $request->motivo,
                    auth()->id(),
                    $request->ip(),
                    substr((string) $request->userAgent(), 0, 512),
                ]);
                return DB::selectOne('SELECT @id_nuevo AS id')->id;
            });

            return response()->json(['ok' => true, 'id' => $idNuevo]);
        } catch (\Illuminate\Database\QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('generarNuevaVersionDescriptivo: ' . $e->getMessage());
            return response()->json(['message' => 'No se pudo generar la nueva versión.'], 500);
        }
    }
}
