<?php

namespace App\Http\Controllers\RRHH;

use App\Http\Controllers\Controller;
use App\Support\AccesoLegajos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class NovedadesController extends Controller
{
    public function registroNovedades()
    {
        return view('novedades.registroNovedades');
    }

    public function controlNovedades()
    {
        return view('novedades.controlNovedades');
    }

    public function configNovedades()
    {
        return view('novedades.configNovedades');
    }

    public function misNovedades()
    {
        return view('novedades.misNovedades');
    }

    public function vistaHistorico()
    {
        return view('novedades.historicoNovedades');
    }

    public function listarCategorias()
    {
        try {
            $rol = Auth::user()->rol;

            $categorias = DB::select(
                'CALL SP_LISTA_CATEG_NOVEDADES_POR_ROL(?)',
                [$rol]
            );

            return response()->json($categorias);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Error al cargar categorías',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarNovedadesSelector()
    {
        try {

            $novedades = DB::select('CALL SP_BUSCAR_NOVEDADES()');

            return response()->json($novedades);
        } catch (\Exception $e) {

            return response()->json([
                'error' => 'Error SP',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function cargarTablaNovedades()
    {
        try {
            $data = DB::select('CALL SP_TABLA_NOVEDADES()');
            return response()->json([
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function registrarNovedad(Request $request)
    {
        try {

            foreach ($request->idNovedad as $index => $idNovedad) {

                DB::statement(
                    "CALL SP_REGISTRAR_NOVEDAD(
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @mensaje
                )",
                    [
                        $request->legajo,                         // p_legajo
                        $idNovedad,                               // p_id_novedad
                        now(),                                    // p_fecha_registro
                        $request->fechaDesde[$index] ?? null,     // p_fecha_desde
                        $request->fechaHasta[$index] ?? null,     // p_fecha_hasta
                        $request->fechaAplicacion ?? null,        // p_fecha_aplicacion
                        $request->valor[$index] ?? null,          // p_valor1
                        null,                                     // p_valor2
                        null,                                     // p_centro_costo
                        $request->valor[$index] ?? null,          // p_duracion
                        auth()->user()->name,                     // p_registrante
                        $request->descripcion[$index] ?? null,    // p_descripcion
                        null,                                     // p_annio
                        null,                                     // p_tipo
                        null,                                     // p_numAtencion
                        null,                                     // p_paciente
                        null,                                     // p_concepto
                        null                                      // p_cuotas
                    ]
                );
            }

            $resultado = DB::select("SELECT @mensaje AS mensaje");

            return response()->json([
                'success' => true,
                'mensaje' => $resultado[0]->mensaje
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al registrar la novedad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function registrarNovedadMasiva(Request $request)
    {
        $request->validate([
            'fechaAplicacion'         => ['nullable', 'date_format:Y-m-d'],
            'detalle'                 => ['required', 'array', 'min:1'],
            'detalle.*.legajo'        => ['required', 'integer'],
            'detalle.*.idNovedad'     => ['required', 'integer'],
            'detalle.*.fechaDesde'    => ['required', 'date_format:Y-m-d'],
            'detalle.*.fechaHasta'    => ['required', 'date_format:Y-m-d', 'after_or_equal:detalle.*.fechaDesde'],
            'detalle.*.valor'         => ['required', 'numeric', 'gt:0'],
            'detalle.*.observaciones' => ['nullable', 'string'],
        ]);

        $detalle    = $request->input('detalle');

        $sinAcceso = collect($detalle)->pluck('legajo')->unique()
            ->reject(fn($legajo) => AccesoLegajos::puede($request->user(), 'legajo', $legajo));

        if ($sinAcceso->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'mensaje' => 'No tenés acceso a estos legajos: ' . $sinAcceso->implode(', '),
            ], 403);
        }

        $usuario    = auth()->user()->name;
        $hoy        = now()->format('Y-m-d');
        $errores    = [];
        $procesados = 0;

        foreach ($detalle as $fila) {
            $legajo = (int) $fila['legajo'];

            try {
                // Evita arrastrar el mensaje de la iteración anterior si el SP no setea @msj
                DB::statement("SET @msj = NULL");

                DB::statement("CALL SP_REGISTRAR_NOVEDAD(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @msj)", [
                    $legajo,
                    (int) $fila['idNovedad'],
                    $hoy,
                    $fila['fechaDesde'],
                    $fila['fechaHasta'],
                    $request->fechaAplicacion,
                    0,                              // valor1
                    0,                              // valor2
                    null,                           // centroCosto
                    $fila['valor'],                 // cantidadFinal
                    $usuario,
                    $fila['observaciones'] ?? null, // descripcion
                    null,                           // annio
                    null,                           // tipoVacaciones
                    null,                           // numAtencion
                    null,                           // pacienteAtencion
                    null,                           // conceptoAtencion
                    null,                           // cantidadCuotas
                ]);

                $resultado = DB::selectOne("SELECT @msj AS mensaje")->mensaje ?? 'Sin respuesta del SP';

                if (str_contains($resultado, 'correctamente') || $resultado === 'OK') {
                    $procesados++;
                } else {
                    $errores[] = ['legajo' => $legajo, 'mensaje' => $resultado];
                }
            } catch (\Throwable $e) {
                report($e);
                $errores[] = ['legajo' => $legajo, 'mensaje' => 'Error inesperado al registrar'];
            }
        }

        $total = count($detalle);

        return response()->json([
            'success'    => $procesados > 0,
            'procesados' => $procesados,
            'total'      => $total,
            'errores'    => $errores,
            'mensaje'    => $errores
                ? "Se registraron $procesados de $total."
                : 'Novedades registradas correctamente.',
        ]);
    }

    public function listarNovedadesPorArea(Request $request)
    {
        try {
            $rol = Auth::user()->rol;
            $legajo = Auth::user()->legajo;

            $idNovedad = ($request->idNovedad && $request->idNovedad !== "") ? $request->idNovedad : null;
            $paraFinnegans = ($request->has('paraFinnegans') && $request->paraFinnegans !== null && $request->paraFinnegans !== "")
                ? $request->paraFinnegans
                : null;
            $desde = ($request->desde && $request->desde !== "") ? $request->desde : null;
            $hasta = ($request->hasta && $request->hasta !== "") ? $request->hasta : null;
            $liquidada = 0;

            if ($rol === 'Coordinador/a') {
                $areaId = (string) Auth::user()->area_id; // lo forzamos a string igual
            } else {
                $areaId = ($request->area_id && $request->area_id !== "") ? $request->area_id : null;
            }

            $ListaNovedades = DB::select("CALL SP_LISTA_NOVEDADES_REGISTRADAS_TABLA(?,?,?,?,?,?,?,?)", [
                $areaId,
                $idNovedad,
                $paraFinnegans,
                $desde,
                $hasta,
                $rol,
                $legajo,
                $liquidada
            ]);

            return response()->json([
                'data' => $ListaNovedades
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function listarMisNovedades(Request $request)
    {
        try {
            $idNovedad = ($request->idNovedad && $request->idNovedad !== "") ? (int)$request->idNovedad : null;
            $legajo = Auth::user()->legajo;
            $desde = ($request->desde && $request->desde !== "") ? $request->desde : null;
            $hasta = ($request->hasta && $request->hasta !== "") ? $request->hasta : null;
            $liquidada = null;

            $ListaNovedades = DB::select("CALL SP_LISTA_NOVEDADESXCOLABORADOR (?,?,?,?,?)", [
                $legajo,
                $liquidada,
                $desde,
                $hasta,
                $idNovedad
            ]);

            return response()->json([
                'data' => $ListaNovedades
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function listarHistoricoNovedades(Request $request)
    {
        try {
            $rol = Auth::user()->rol;
            $legajo = Auth::user()->legajo;

            $idNovedad = ($request->idNovedad && $request->idNovedad !== "") ? $request->idNovedad : null;
            $paraFinnegans = ($request->has('paraFinnegans') && $request->paraFinnegans !== null && $request->paraFinnegans !== "")
                ? $request->paraFinnegans
                : null;
            $desde = ($request->desde && $request->desde !== "") ? $request->desde : null;
            $hasta = ($request->hasta && $request->hasta !== "") ? $request->hasta : null;
            $liquidada = 1;

            if ($rol === 'Coordinador/a') {
                $areaId = (string) Auth::user()->area_id; // lo forzamos a string igual
            } else {
                $areaId = ($request->area_id && $request->area_id !== "") ? $request->area_id : null;
            }

            $ListaNovedades = DB::select("CALL SP_LISTA_NOVEDADES_REGISTRADAS(?,?,?,?,?,?,?,?)", [
                $areaId,
                $idNovedad,
                $paraFinnegans,
                $desde,
                $hasta,
                $rol,
                $legajo,
                $liquidada
            ]);

            return response()->json([
                'data' => $ListaNovedades
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function verNovedad($codigo)
    {
        $novedad = DB::select(
            'CALL SP_VER_NOVEDAD(?)',
            [$codigo]
        );

        if (empty($novedad)) {
            return response()->json(['error' => 'Novedad no encontrada'], 404);
        }

        return response()->json($novedad[0]);
    }

    public function altaNuevaNovedad(Request $request)
    {
        $request->validate([
            'codigo'     => 'required|string|max:50',
            'nombre'     => 'required|string|max:250',
            'tipo_valor' => 'nullable|string|max:50'
        ]);

        DB::statement(
            'CALL SP_NUEVA_NOVEDAD(?, ?, ?, ?, @mensaje)',
            [
                $request->codigo,
                $request->nombre,
                $request->tipo_valor
            ]
        );

        $mensaje = DB::selectOne('SELECT @mensaje AS mensaje')->mensaje;

        return response()->json([
            'mensaje' => $mensaje
        ]);
    }

    public function subirComprobante(Request $request)
    {
        $request->validate([
            'id_nxe' => 'required|integer|exists:novedadxempleados,id_nxe',
            'comprobantes' => 'required',
            'comprobantes.*' => 'file|max:5120'
        ]);

        DB::beginTransaction();

        try {

            $idNxe   = $request->id_nxe;
            $usuario = auth()->id();

            foreach ($request->file('comprobantes') as $archivo) {

                $nombreOriginal = $archivo->getClientOriginalName();
                $mime           = $archivo->getMimeType();
                $extension      = $archivo->getClientOriginalExtension();

                $nombreArchivo = uniqid('comp_') . '.' . $extension;
                $ruta = "comprobantes/novedades/{$idNxe}";

                $archivo->storeAs($ruta, $nombreArchivo);

                $idComprobante = DB::table('comprobantes')->insertGetId([
                    'nombre_original' => $nombreOriginal,
                    'nombre_archivo'  => $nombreArchivo,
                    'ruta'            => $ruta,
                    'tipo_mime'       => $mime,
                    'usuario'         => $usuario,
                    'fecha_subida'    => now()
                ]);

                DB::table('comprobantesxnovedad')->insert([
                    'id_comprobante' => $idComprobante,
                    'id_novedad'     => $idNxe
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'mensaje' => 'Comprobante/s subido/s correctamente'
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al subir el comprobante',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function listarComprobantes($idNovedad)
    {
        $comprobantes = DB::table('comprobantes as c')
            ->join('comprobantesxnovedad as cxn', 'cxn.id_comprobante', '=', 'c.id')
            ->where('cxn.id_novedad', $idNovedad) // 👈 ESTE ID
            ->select('c.id')
            ->orderBy('c.fecha_subida')
            ->get();

        return response()->json($comprobantes);
    }

    public function verComprobante($id)
    {
        $comp = DB::table('comprobantes')->where('id', $id)->first();

        if (!$comp) {
            abort(404);
        }

        $path = $comp->ruta . '/' . $comp->nombre_archivo;

        if (!Storage::disk('private')->exists($path)) {
            abort(404, 'Archivo no encontrado');
        }

        return Storage::disk('private')->response(
            $path,
            null,
            ['Content-Type' => $comp->tipo_mime]
        );
    }

    public function listar()
    {
        try {

            $novedades = DB::select('CALL SP_LISTA_NOVEDADES()');

            return response()->json($novedades);
        } catch (\Exception $e) {

            return response()->json([
                'error' => true,
                'mensaje' => 'Error al cargar novedades',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function verDetalleRegistroNovedad($idRegistro)
    {
        try {
            $data = DB::select("CALL SP_VER_DETALLE_NOVEDAD(?)", [$idRegistro]);

            if (count($data) === 0) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'No se encontró el detalle de la novedad'
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $data[0]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Error al obtener el detalle de la novedad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function anular(Request $request)
    {
        try {

            $idRegistro = $request->idRegistro;

            DB::statement(
                "CALL SP_ELIMINAR_NOVEDAD_EMPLEADO(?, @p_mensaje)",
                [$idRegistro]
            );

            $mensaje = DB::selectOne("SELECT @p_mensaje AS mensaje");

            return response()->json([
                'success' => true,
                'mensaje' => $mensaje->mensaje
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al anular la novedad',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function actualizar(Request $request)
    {
        try {

            $idRegistro = $request->idRegistro;
            $fechaDesde = $request->fechaDesde;
            $fechaHasta = $request->fechaHasta;
            $duracion = $request->duracion;
            $descripcion = $request->descripcion;
            $nAtencion = $request->nAtencion;
            $paciente = $request->paciente;
            $concepto = $request->concepto;
            $cuotas = $request->cuotas;
            $annio = $request->annio;
            $idNovedad = $request->idNovedad;
            $fechaAplicacion = $request->fechaAplicacion;
            $id = Auth::user()->id;

            $duracion = str_replace('$', '', $duracion);
            $duracion = str_replace('.', '', $duracion);
            $duracion = str_replace(',', '.', $duracion);
            $duracion = trim($duracion);

            DB::statement(
                "CALL SP_ACTUALIZAR_NOVEDAD(?,?,?,?,?,?,?,?,?,?,?,?,?,@p_mensaje)",
                [
                    $idRegistro,
                    $fechaDesde,
                    $fechaHasta,
                    $duracion,
                    $descripcion,
                    $nAtencion,
                    $paciente,
                    $concepto,
                    $cuotas,
                    $annio,
                    $idNovedad,
                    $fechaAplicacion,
                    $id,
                ]
            );

            $mensaje = DB::selectOne("SELECT @p_mensaje as mensaje");

            return response()->json([
                'success' => true,
                'mensaje' => $mensaje->mensaje
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al actualizar la novedad',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function liquidarNovedades(Request $request)
    {
        $ids = $request->input('ids');

        if (!$ids || count($ids) == 0) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'No se seleccionaron registros'
            ]);
        }

        DB::beginTransaction();

        try {
            foreach ($ids as $id) {
                DB::select('CALL SP_LIQUIDAR_NOVEDADEDES(?)', [$id]);
            }

            DB::commit();

            return response()->json([
                'ok' => true,
                'mensaje' => 'Novedades liquidadas correctamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error al liquidar',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function crearNuevoConceptoNovedad(Request $request)
    {
        try {

            $request->validate([
                'codigoNovedad' => 'required|string|max:50',
                'nombreNovedad' => 'required|string|max:250',
                'tipoValor' => 'required|string|max:50',
                'paraFinnegans' => 'required|in:0,1'
            ]);

            $codigo = $request->codigoNovedad;
            $nombre = $request->nombreNovedad;
            $tipoValor = $request->tipoValor;
            $limite = $request->limiteNovedad ?: null;
            $paraFinnegans = $request->paraFinnegans;
            $abreviaturaNovedad = $request->abreviaturaNovedad;

            DB::statement("CALL SP_NUEVA_NOVEDAD(?, ?, ?, ?, ?, ?, @p_mensaje)", [
                $codigo,
                $nombre,
                $tipoValor,
                $limite,
                $paraFinnegans,
                $abreviaturaNovedad
            ]);

            $resultado = DB::selectOne("SELECT @p_mensaje as mensaje");

            $mensaje = $resultado->mensaje ?? 'Sin respuesta';

            $ok = $mensaje === 'Novedad creada correctamente';

            return response()->json([
                'ok' => $ok,
                'mensaje' => $mensaje
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error al crear novedad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function editarConceptoNovedad(Request $request)
    {
        try {

            $request->validate([
                'idNovedad' => 'required|integer',
                'codigoEdit' => 'required|string|max:50',
                'novedadEdit' => 'required|string|max:100',
                'tipoValorEdit' => 'required|string|max:50',
                'paraFinnegansEdit' => 'required|in:0,1',
                'activaEdit' => 'required|in:0,1',
            ]);

            DB::statement("CALL SP_MODIFICAR_CONCEPTO_NOVEDAD(?,?,?,?,?,?,?)", [
                $request->idNovedad,
                $request->codigoEdit,
                $request->novedadEdit,
                $request->tipoValorEdit,
                $request->limiteEdit ?: null,
                $request->paraFinnegansEdit,
                $request->activaEdit
            ]);

            return response()->json([
                'ok' => true,
                'mensaje' => 'Novedad actualizada correctamente'
            ]);
        } catch (\Exception $e) {

            \Log::error('Error al modificar novedad', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error al modificar novedad',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function exportarExcel(Request $request)
    {
        $idNovedad = ($request->idNovedad && $request->idNovedad !== "")
            ? (int)$request->idNovedad
            : null;

        $paraFinnegans = ($request->paraFinnegans === '' || $request->paraFinnegans === null)
            ? null
            : (int)$request->paraFinnegans;

        $rol = Auth::user()->rol;
        $legajo = Auth::user()->legajo;

        $desde = ($request->desde && $request->desde !== "")
            ? $request->desde
            : null;

        $hasta = ($request->hasta && $request->hasta !== "")
            ? $request->hasta
            : null;

        $liquidada = 0;

        if ($rol === 'Coordinador/a') {
            $areaId = Auth::user()->area_id;
        } else {
            $areaId = ($request->area_id && $request->area_id !== "")
                ? (int)$request->area_id
                : null;
        }

        $novedades = DB::select(
            "CALL SP_LISTA_NOVEDADES_REGISTRADAS(?,?,?,?,?,?,?,?)",
            [
                $areaId,
                $idNovedad,
                $paraFinnegans,
                $desde,
                $hasta,
                $rol,
                $legajo,
                $liquidada
            ]
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Novedades');

        // ==========================
        // ENCABEZADOS
        // ==========================

        $headers = [
            'ID',
            'AREA',
            'LEGAJO',
            'NOVEDAD',
            'CENTROCOSTO',
            'VALOR1',
            'VALOR2',
            'FECHAAPLICACION',
            'FECHADESDE',
            'FECHAHASTA',
            'DESCRIPCION',
            'COLABORADOR',
            'CONCEPTO_NOVEDAD'
        ];

        $columna = 'A';

        foreach ($headers as $header) {
            $sheet->setCellValue($columna . '1', $header);
            $columna++;
        }

        $sheet->getStyle('A1:M1')
            ->getFont()
            ->setBold(true);

        // ==========================
        // DATOS
        // ==========================

        $fila = 2;

        foreach ($novedades as $nov) {

            $sheet->setCellValue("A{$fila}", $nov->REGISTRO ?? '');

            $sheet->setCellValue("B{$fila}", $nov->AREA ?? '');

            $sheet->setCellValueExplicit(
                "C{$fila}",
                str_pad($nov->LEGAJO ?? '', 5, '0', STR_PAD_LEFT),
                DataType::TYPE_STRING
            );

            $sheet->setCellValue("D{$fila}", $nov->CODIGO_NOVEDAD ?? '');

            $sheet->setCellValue("E{$fila}", $nov->CENTRO_COSTO ?? '');

            $sheet->setCellValue("F{$fila}", $nov->DURACION ?? '');

            $sheet->setCellValue("G{$fila}", $nov->VALOR2 ?? '');

            // FECHA APLICACION
            if (!empty($nov->FECHA_APLICACION)) {
                $sheet->setCellValue(
                    "H{$fila}",
                    Date::PHPToExcel(
                        new \DateTime($nov->FECHA_APLICACION)
                    )
                );
            }

            // FECHA DESDE
            if (!empty($nov->FECHA_DESDE)) {
                $sheet->setCellValue(
                    "I{$fila}",
                    Date::PHPToExcel(
                        new \DateTime($nov->FECHA_DESDE)
                    )
                );
            }

            // FECHA HASTA
            if (!empty($nov->FECHA_HASTA)) {
                $sheet->setCellValue(
                    "J{$fila}",
                    Date::PHPToExcel(
                        new \DateTime($nov->FECHA_HASTA)
                    )
                );
            }

            $sheet->setCellValue("K{$fila}", $nov->DESCRIPCION ?? '');

            $sheet->setCellValue("L{$fila}", $nov->COLABORADOR ?? '');

            $sheet->setCellValue("M{$fila}", $nov->NOVEDAD_NOMBRE ?? '');

            $fila++;
        }

        // ==========================
        // FORMATOS
        // ==========================

        $sheet->getStyle('H:H')
            ->getNumberFormat()
            ->setFormatCode('dd/mm/yyyy');

        $sheet->getStyle('I:I')
            ->getNumberFormat()
            ->setFormatCode('dd/mm/yyyy');

        $sheet->getStyle('J:J')
            ->getNumberFormat()
            ->setFormatCode('dd/mm/yyyy');

        // ==========================
        // AUTO SIZE
        // ==========================

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)
                ->setAutoSize(true);
        }

        // ==========================
        // DESCARGA
        // ==========================

        $writer = new Xlsx($spreadsheet);

        $nombreArchivo =
            'Novedades_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $nombreArchivo,
            [
                'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ]
        );
    }

    public function exportarExcelHist(Request $request)
    {
        $idNovedad = ($request->idNovedad && $request->idNovedad !== "")
            ? (int)$request->idNovedad
            : null;

        $paraFinnegans = ($request->paraFinnegans === '' || $request->paraFinnegans === null)
            ? null
            : (int)$request->paraFinnegans;

        $rol = Auth::user()->rol;
        $legajo = Auth::user()->legajo;

        $desde = ($request->desde && $request->desde !== "")
            ? $request->desde
            : null;

        $hasta = ($request->hasta && $request->hasta !== "")
            ? $request->hasta
            : null;

        $liquidada = 1;

        if ($rol === 'Coordinador/a') {
            $areaId = Auth::user()->area_id;
        } else {
            $areaId = ($request->area_id && $request->area_id !== "")
                ? (int)$request->area_id
                : null;
        }

        $novedades = DB::select(
            "CALL SP_LISTA_NOVEDADES_REGISTRADAS(?,?,?,?,?,?,?,?)",
            [
                $areaId,
                $idNovedad,
                $paraFinnegans,
                $desde,
                $hasta,
                $rol,
                $legajo,
                $liquidada
            ]
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Novedades');

        // ==========================
        // ENCABEZADOS
        // ==========================

        $headers = [
            'ID',
            'AREA',
            'LEGAJO',
            'NOVEDAD',
            'CENTROCOSTO',
            'VALOR1',
            'VALOR2',
            'FECHAAPLICACION',
            'FECHADESDE',
            'FECHAHASTA',
            'DESCRIPCION',
            'COLABORADOR',
            'CONCEPTO_NOVEDAD'
        ];

        $columna = 'A';

        foreach ($headers as $header) {
            $sheet->setCellValue($columna . '1', $header);
            $columna++;
        }

        $sheet->getStyle('A1:M1')
            ->getFont()
            ->setBold(true);

        // ==========================
        // DATOS
        // ==========================

        $fila = 2;

        foreach ($novedades as $nov) {

            $sheet->setCellValue("A{$fila}", $nov->REGISTRO ?? '');

            $sheet->setCellValue("B{$fila}", $nov->AREA ?? '');

            $sheet->setCellValueExplicit(
                "C{$fila}",
                str_pad($nov->LEGAJO ?? '', 5, '0', STR_PAD_LEFT),
                DataType::TYPE_STRING
            );

            $sheet->setCellValue("D{$fila}", $nov->CODIGO_NOVEDAD ?? '');

            $sheet->setCellValue("E{$fila}", $nov->CENTRO_COSTO ?? '');

            $sheet->setCellValue("F{$fila}", $nov->DURACION ?? '');

            $sheet->setCellValue("G{$fila}", $nov->VALOR2 ?? '');

            // FECHA APLICACION
            if (!empty($nov->FECHA_APLICACION)) {
                $sheet->setCellValue(
                    "H{$fila}",
                    Date::PHPToExcel(
                        new \DateTime($nov->FECHA_APLICACION)
                    )
                );
            }

            // FECHA DESDE
            if (!empty($nov->FECHA_DESDE)) {
                $sheet->setCellValue(
                    "I{$fila}",
                    Date::PHPToExcel(
                        new \DateTime($nov->FECHA_DESDE)
                    )
                );
            }

            // FECHA HASTA
            if (!empty($nov->FECHA_HASTA)) {
                $sheet->setCellValue(
                    "J{$fila}",
                    Date::PHPToExcel(
                        new \DateTime($nov->FECHA_HASTA)
                    )
                );
            }

            $sheet->setCellValue("K{$fila}", $nov->DESCRIPCION ?? '');

            $sheet->setCellValue("L{$fila}", $nov->COLABORADOR ?? '');

            $sheet->setCellValue("M{$fila}", $nov->NOVEDAD_NOMBRE ?? '');

            $fila++;
        }

        // ==========================
        // FORMATOS
        // ==========================

        $sheet->getStyle('H:H')
            ->getNumberFormat()
            ->setFormatCode('dd/mm/yyyy');

        $sheet->getStyle('I:I')
            ->getNumberFormat()
            ->setFormatCode('dd/mm/yyyy');

        $sheet->getStyle('J:J')
            ->getNumberFormat()
            ->setFormatCode('dd/mm/yyyy');

        // ==========================
        // AUTO SIZE
        // ==========================

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)
                ->setAutoSize(true);
        }

        // ==========================
        // DESCARGA
        // ==========================

        $writer = new Xlsx($spreadsheet);

        $nombreArchivo =
            'Novedades_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            $nombreArchivo,
            [
                'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ]
        );
    }

    public function registrarPrestamo(Request $request)
    {
        $request->validate([
            'legajo' => ['required', 'integer'],
            'monto' => ['required', 'numeric', 'min:0.01'],
            'cuotas' => ['required', 'integer', 'min:1'],
            'fecha_inicio' => ['required', 'date'],
        ]);

        try {

            DB::statement("SET @idPrestamo = NULL");

            DB::transaction(function () use ($request) {

                $idUser = Auth::id();

                $legajo = $request->legajo;
                $monto = $request->monto;
                $cantidadCuotas = (int) $request->cuotas;

                $fechaInicio = Carbon::parse(
                    $request->fecha_inicio
                )->startOfMonth();

                // 1. REGISTRAR CABECERA

                DB::statement(
                    "CALL SP_REGISTRAR_PRESTAMO(?, ?, ?, ?, ?, @idPrestamo)",
                    [
                        $idUser,
                        $legajo,
                        $monto,
                        $cantidadCuotas,
                        $fechaInicio->format('Y-m-d')
                    ]
                );

                // 2. RECUPERAR ID DEL PRÉSTAMO

                $resultado = DB::selectOne(
                    "SELECT @idPrestamo AS idPrestamo",
                    [],
                    false
                );

                $idPrestamo = $resultado->idPrestamo ?? null;

                // DEPURACIÓN
                \Log::info("ID del préstamo generado:", [
                    'idPrestamo' => $idPrestamo
                ]);

                if (empty($idPrestamo)) {
                    throw new \Exception(
                        "No se pudo recuperar el ID del préstamo registrado."
                    );
                }

                // 3. CALCULAR IMPORTES EN CENTAVOS

                $totalCentavos = (int) round(
                    (float) $monto * 100
                );

                $cuotaBase = intdiv(
                    $totalCentavos,
                    $cantidadCuotas
                );

                $diferencia = $totalCentavos % $cantidadCuotas;

                if ($cuotaBase <= 0) {
                    throw new Exception("El importe de las cuotas debe ser mayor a cero");
                }

                // 4. GENERAR CUOTAS

                for ($i = 1; $i <= $cantidadCuotas; $i++) {

                    $periodo = $fechaInicio->copy()
                        ->addMonths($i - 1);

                    $importeCentavos = $cuotaBase;

                    // Ajustar diferencia en última cuota
                    if ($i === $cantidadCuotas) {
                        $importeCentavos += $diferencia;
                    }

                    $importeCuota = number_format(
                        $importeCentavos / 100,
                        2,
                        '.',
                        ''
                    );

                    DB::statement(
                        "CALL SP_REGISTRAR_CUOTAS_PRESTAMO(?, ?, ?, ?, ?, ?)",
                        [
                            $idUser,
                            $idPrestamo,
                            $i,
                            $periodo->format('Y-m-d'),
                            $importeCuota,
                            $legajo
                        ]
                    );
                }
            });

            return response()->json([
                'success' => true,
                'mensaje' => 'Préstamo registrado correctamente'
            ]);
        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al registrar el préstamo',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
