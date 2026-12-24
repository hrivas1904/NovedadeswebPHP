<?php

namespace App\Http\Controllers\RRHH;

use App\Http\Controllers\Controller;
use App\Support\AccesoLegajos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\QueryException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

use function PHPUnit\TestFixture\func;

class PersonalController extends Controller
{
    public function nominaPersonal()
    {
        return view('personal.nominaPersonal');
    }

    public function controlAsistencia()
    {
        return view('personal.controlAsistencia');
    }

    public function cronogramaPersonal()
    {
        return view('personal.cronogramaPersonal');
    }

    public function registroAsistencia()
    {
        return view('personal.registroAsistencia');
    }

    public function Configuraciones()
    {
        return view('personal.configuraciones');
    }

    public function nominaPersonalBaja()
    {
        return view('personal.personalBaja');
    }

    public function solicitudes()
    {
        return view('novedades.solicitudes');
    }

    public function miLegajo()
    {
        return view('personal.miLegajo');
    }

    public function administrarUsuarios()
    {
        return view('personal.administrarUsuarios');
    }

    public function administrarObraSociales()
    {
        return view('personal.obrasSociales');
    }

    public function controlTarjas()
    {
        return view('personal.tarjas');
    }

    public function flyerPublico()
    {
        return view('flyers.flyer');
    }

    public function monotributistasView()
    {
        return view('personal.monotributistas');
    }

    public function listarAreas()
    {
        try {
            $areas = DB::select('CALL SP_LISTA_AREAS()');

            return response()->json($areas);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener áreas',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarCategorias()
    {
        try {
            $categorias = DB::select('CALL SP_LISTA_CATEG_EMPLEADOS()');

            return response()->json($categorias);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener categorías',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarTipoConvenio()
    {
        try {
            $convenios = DB::select('CALL SP_TIPOS_CONVENIO()');

            return response()->json($convenios);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener convenios',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarRegimenes()
    {
        try {
            $regimen = DB::select('CALL SP_LISTA_REGIMEN()');

            return response()->json($regimen);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener regimenes',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarEstados()
    {
        try {
            $estados = DB::select('CALL SP_TIPO_ESTADOS()');

            return response()->json($estados);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener estados',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarRolesXCategoria($id)
    {
        try {
            // Payroll category and actual job role are independent.
            // Keep the existing endpoint and response keys for both employee forms.
            $roles = DB::table('categ_empleados')->where('ID_CATEG', $id)->exists()
                ? DB::table('rol_empleados')->orderBy('NOMBRE')->orderBy('ID_ROL')
                ->get(['ID_ROL as id_rol', 'NOMBRE as nombre'])
                : collect();

            return response()->json($roles);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener roles',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarObraSocial()
    {
        $obras = DB::select('CALL SP_LISTA_OBRA_SOCIAL()');

        $data = collect($obras)->map(function ($o) {
            return [
                'id' => $o->id,
                'text' => $o->nombre,
                'codigo' => $o->codigo,
                'estado' => $o->estado,
            ];
        });

        return response()->json($data);
    }

    public function obtenerPuestoTrabajoActivos()
    {
        $puestos = DB::select("CALL SP_PUESTOS_TRABAJO_SELECTOR()");
        return response()->json(["data" => $puestos]);
    }

    public function obtenerCategoriasActivas()
    {
        $categorias = DB::select("SELECT id_categ, nombre FROM categ_empleados WHERE estado=1");
        return response()->json(["data" => $categorias]);
    }

    public function obtenerRegimenesActivos()
    {
        $regimenes = DB::select("SELECT id, regimen, horasDiarias FROM regimenes WHERE activo=1");
        return response()->json(["data" => $regimenes]);
    }

    public function guardarAltaPersonal(Request $request)
    {
        $request->validate([
            'nombre'            => 'required|string|max:255',
            'apellido'          => 'required|string|max:255',
            'dni'               => 'required|digits_between:7,8',
            'cuil'              => 'required|digits:11',
            'fechaNacimiento'   => 'required|date|before:today',
            'telefono'          => 'required|string|max:20',
            'correoElectronico' => 'nullable|email|max:255',
            'domicilio'         => 'required|string|max:512',
            'localidad'         => 'required|string|max:255',
            'estadoCivil'       => 'nullable|string|max:128',
            'genero'            => 'nullable|string|max:25',
            'titulo'            => 'nullable|in:SI,NO',
            'descripcionTitulo' => 'nullable|string|max:255',
            'matricula'         => 'nullable|string|max:50',

            'tipoVinculo'       => 'required|in:DEPENDENCIA,EXTERNO',
            'fechaIngreso'      => 'required|date',
            'fechaFinPrueba'    => 'nullable|date|after_or_equal:fechaIngreso',
            'puestoTrabajo'     => 'required_if:tipoVinculo,DEPENDENCIA|nullable|integer',
            'categoria'         => 'required_if:tipoVinculo,DEPENDENCIA|nullable|integer',
            'regimen'           => 'required_if:tipoVinculo,DEPENDENCIA|nullable|integer',
            'horasDiarias'      => 'required_if:tipoVinculo,DEPENDENCIA|nullable|numeric',
            'tipoContratoDep'   => 'required_if:tipoVinculo,DEPENDENCIA|nullable|string|max:45',
            'obraSocial'        => 'nullable|integer',
            'convenio'          => 'nullable|in:SANIDAD,FUERA DE CONVENIO',
            'sindicato'         => 'nullable|in:SI,NO',
            'tipoContratoExt'   => 'required_if:tipoVinculo,EXTERNO|nullable|string|max:45',
            'servicioExterno'   => 'nullable|integer',
            'razonSocial'       => 'nullable|string|max:255',

            'nombreEmergencia.*'           => 'nullable|string|max:255',
            'telefonoEmergencia.*'         => 'nullable|string|max:20',
            'parentescoEmergencia.*'       => 'nullable|string|max:45',
            'familiarNombrePersonal.*'     => 'nullable|string|max:255',
            'familiarDniPersonal.*'        => 'nullable|digits_between:7,8',
            'familiarNacimientoPersonal.*' => 'nullable|date',
            'familiarParentescoPersonal.*' => 'nullable|string|max:45',
        ]);

        $tipo  = $request->tipoVinculo;
        $audit = [auth()->id(), $request->ip(), substr((string) $request->userAgent(), 0, 512)];

        try {
            $resultado = DB::transaction(function () use ($request, $tipo, $audit) {

                // 1) Persona
                DB::statement('CALL SP_ALTA_PERSONAL(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, @id_personal)', [
                    $request->nombre,
                    $request->apellido,
                    $request->dni,
                    $request->cuil,
                    $request->fechaNacimiento,
                    $request->telefono,
                    $request->correoElectronico,
                    $request->domicilio,
                    $request->localidad,
                    $request->estadoCivil,
                    $request->genero,
                    $request->titulo,
                    $request->descripcionTitulo,
                    $request->matricula,
                    ...$audit,
                ]);
                $idPersonal = DB::selectOne('SELECT @id_personal AS id')->id;

                // 2) Vínculo (cabecera + legajo)
                DB::statement('CALL SP_ALTA_VINCULO(?,?,?,?,?,?,?, @id_vinculo, @legajo)', [
                    $tipo,
                    $idPersonal,
                    $request->fechaIngreso,
                    $request->fechaFinPrueba,
                    ...$audit,
                ]);
                $vinculo = DB::selectOne('SELECT @id_vinculo AS id_vinculo, @legajo AS legajo');

                // 3) Detalle según tipo
                if ($tipo === 'DEPENDENCIA') {
                    DB::statement('CALL SP_ALTA_TRAMO_DEPENDENCIA(?,?,?,?,?,?,?,?,?,?,?,?,?, @id_tramo)', [
                        $vinculo->id_vinculo,
                        $request->puestoTrabajo,
                        $request->categoria,
                        $request->regimen,
                        $request->horasDiarias,
                        $request->tipoContratoDep,
                        $request->obraSocial,
                        $request->convenio,
                        $request->sindicato === 'SI' ? 1 : 0,
                        $request->fechaIngreso,
                        ...$audit,
                    ]);
                } else {
                    DB::statement('CALL SP_ALTA_VINCULO_MED_MONOTRIBUT(?,?,?,?,?,?,?)', [
                        $vinculo->id_vinculo,
                        $request->servicioExterno,
                        $request->razonSocial,
                        $request->tipoContratoExt,
                        ...$audit,
                    ]);
                }

                // 4) Contactos de emergencia (solo filas con nombre)
                foreach ((array) $request->nombreEmergencia as $i => $nombre) {
                    if (trim((string) $nombre) === '') continue;
                    DB::statement('CALL SP_ALTA_CONTACTO_PERSONAL(?,?,?,?,?,?,?)', [
                        $idPersonal,
                        $nombre,
                        $request->telefonoEmergencia[$i] ?? null,
                        $request->parentescoEmergencia[$i] ?? null,
                        ...$audit,
                    ]);
                }

                // 5) Familiares
                foreach ((array) $request->familiarNombrePersonal as $i => $nombre) {
                    if (trim((string) $nombre) === '') continue;
                    DB::statement('CALL SP_ALTA_FAMILIAR_PERSONAL(?,?,?,?,?,?,?,?)', [
                        $idPersonal,
                        $nombre,
                        $request->familiarDniPersonal[$i] ?? null,
                        $request->familiarNacimientoPersonal[$i] ?? null,
                        $request->familiarParentescoPersonal[$i] ?? null,
                        ...$audit,
                    ]);
                }

                return ['id_personal' => $idPersonal, 'legajo' => $vinculo->legajo];
            });
        } catch (QueryException $e) {
            // SIGNAL 45000 = validación de negocio del SP → mensaje al usuario
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Alta de personal', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo guardar el alta.'], 500);
        }

        return response()->json(['message' => 'Alta registrada.', 'data' => $resultado]);
    }

    private function mensajeSp(QueryException $e, string $generico): string
    {
        // los SIGNAL '45000' de los SP traen el mensaje para el usuario
        return ($e->errorInfo[0] ?? null) === '45000' ? $e->errorInfo[2] : $generico;
    }

    private function errorSp(QueryException $e, string $generico, array $extra = [])
    {
        Log::error($generico, ['error' => $e->getMessage()]);
        return response()->json(
            array_merge(['success' => false, 'mensaje' => $this->mensajeSp($e, $generico)], $extra),
            422
        );
    }

    /** Coordinador/a: siempre su área, sin importar lo que mande el navegador. */
    private function areaPermitida(Request $request)
    {
        return Gate::allows('administrar') || auth()->user()->rol === 'Coordinador/a L2'
            ? ($request->area_id ?: null)
            : (auth()->user()->area_id ?: -1);   // sin área cargada no ve a nadie
    }

    private function normalizarFiltro($valor)
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_array($valor)) {
            return implode(',', $valor);
        }

        return $valor;
    }

    public function obtenerPersonalDependencia(Request $request)
    {
        try {
            $user = auth()->user();
            $veTodo = in_array($user->rol, ['Administrador/a', 'Coordinador/a L2']);

            // coordinador: su área, sin importar lo que mande el navegador
            $areaId = $veTodo
                ? $this->normalizarFiltro($request->area_id)
                : (string) $user->area_id;

            $empleados = DB::select(
                "CALL SP_LISTAR_PERSONAL_DEPENDENCIA(?, ?, ?, ?)",
                [
                    $areaId,
                    $this->normalizarFiltro($request->categ_id),
                    $this->normalizarFiltro($request->p_convenio),
                    $this->normalizarFiltro($request->p_estado),
                ]
            );

            return response()->json(['data' => $empleados]);
        } catch (\Exception $e) {
            Log::error('Listado personal dependencia', ['error' => $e->getMessage()]);
            return response()->json([
                'error'   => true,
                'mensaje' => 'No se pudo cargar el listado de personal.',
            ], 500);
        }
    }

    public function obtenerPersonalMonotributista(Request $request)
    {
        try {
            $user = auth()->user();
            $veTodo = in_array($user->rol, ['Administrador/a', 'Coordinador/a L2']);

            // coordinador: su área, sin importar lo que mande el navegador
            $areaId = $veTodo
                ? $this->normalizarFiltro($request->area_id)
                : (string) $user->area_id;

            $empleados = DB::select(
                "CALL SP_LISTAR_PERSONAL_MONOTRIBUTISTA(?, ?)",
                [
                    $this->normalizarFiltro($request->p_servicio),
                    $this->normalizarFiltro($request->p_estado),
                ]
            );

            return response()->json(['data' => $empleados]);
        } catch (\Exception $e) {
            Log::error('Listado personal dependencia', ['error' => $e->getMessage()]);
            return response()->json([
                'error'   => true,
                'mensaje' => 'No se pudo cargar el listado de personal.',
            ], 500);
        }
    }

    public function listarColaboradoresDatatable(Request $request)
    {
        try {
            $areaId   = $this->normalizarFiltro($request->area_id);
            $categId  = $this->normalizarFiltro($request->categ_id);
            $convenio = $this->normalizarFiltro($request->convenio);
            $estado = $this->normalizarFiltro($request->p_estado);

            $regimen  = $request->p_regimen !== null && $request->p_regimen !== ''
                ? (int)$request->p_regimen
                : null;

            $uti = $request->p_uti !== null && $request->p_uti !== ''
                ? (int)$request->p_uti
                : null;

            $noche = $request->p_noche !== null && $request->p_noche !== ''
                ? (int)$request->p_noche
                : null;

            $empleados = DB::select(
                "CALL SP_LISTA_EMPLEADOS_DATATABLE(?, ?, ?, ?, ?, ?, ?)",
                [$areaId, $categId, $convenio, $regimen, $uti, $noche, $estado]
            );

            return response()->json([
                'data' => $empleados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function exportarListaColabDatatable(Request $request)
    {
        $user   = auth()->user();
        $veTodo = in_array($user->rol, ['Administrador/a', 'Coordinador/a L2']);

        // coordinador: su área, sin importar lo que mande el navegador
        $areaId = $veTodo ? $this->normalizarFiltro($request->area_id) : (string) $user->area_id;

        $data = DB::select('CALL SP_EXPORTAR_PERSONAL_DEPENDENCIA(?, ?, ?, ?)', [
            $areaId,
            $this->normalizarFiltro($request->categ_id),
            $this->normalizarFiltro($request->p_convenio),
            $this->normalizarFiltro($request->p_estado),
        ]);

        $fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '';

        // encabezado => cómo obtener el valor de cada fila
        $columnas = [
            'LEGAJO'             => fn($i) => $i->legajo ? str_pad($i->legajo, 5, '0', STR_PAD_LEFT) : '',
            'COLABORADOR'        => fn($i) => $i->colaborador,
            'ESTADO'             => fn($i) => $i->estado,
            'DNI'                => fn($i) => $i->dni,
            'CUIL'               => fn($i) => $i->cuil,
            'FECHA NACIMIENTO'   => fn($i) => $fecha($i->fecha_nacimiento),
            'EDAD'               => fn($i) => $i->edad,
            'CORREO'             => fn($i) => $i->correo,
            'TELEFONO'           => fn($i) => $i->telefono,
            'DOMICILIO'          => fn($i) => $i->domicilio,
            'LOCALIDAD'          => fn($i) => $i->localidad,
            'ESTADO CIVIL'       => fn($i) => $i->estado_civil,
            'GENERO'             => fn($i) => $i->genero,
            'OBRA SOCIAL'        => fn($i) => $i->obra_social,
            'CÓDIGO OS'          => fn($i) => $i->codigo_os,
            'TITULO'             => fn($i) => $i->titulo,
            'DESCRIPCIÓN TITULO' => fn($i) => $i->descripcion_titulo,
            'MP'                 => fn($i) => $i->matricula,
            'TIPO DE CONTRATO'   => fn($i) => $i->tipo_contrato,
            'FECHA INGRESO'      => fn($i) => $fecha($i->fecha_ingreso),
            'FECHA FIN PRUEBA'   => fn($i) => $fecha($i->fecha_fin_periodo_prueba),
            'FECHA EGRESO'       => fn($i) => $fecha($i->fecha_egreso),
            'MOTIVO BAJA'        => fn($i) => $i->motivo_baja,
            'ANTIGÜEDAD'         => fn($i) => $i->antiguedad,
            'AREA'               => fn($i) => $i->area,
            'SERVICIO'           => fn($i) => $i->servicio,
            'PUESTO'             => fn($i) => $i->puesto,
            'CONVENIO'           => fn($i) => $i->convenio,
            'CATEGORIA'          => fn($i) => $i->categoria,
            'REGIMEN'            => fn($i) => $i->regimen,
            'HORAS'              => fn($i) => $i->horas_diarias,
            'COORDINADOR'        => fn($i) => $i->coordinador,
            'SINDICATO'          => fn($i) => $i->afiliado,
            'NOCHE'              => fn($i) => $i->noche,
            'UTI'                => fn($i) => $i->uti,
            'BANCO'              => fn($i) => $i->banco,
            'CUENTA'             => fn($i) => $i->numero_cuenta,
            'CBU'                => fn($i) => $i->cbu,
        ];

        // columnas de texto (para que Excel no las convierta a número ni les quite ceros)
        $comoTexto = ['LEGAJO', 'DNI', 'CUIL', 'TELEFONO', 'CUENTA', 'CBU'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Nómina');
        $sheet->fromArray(array_keys($columnas), null, 'A1');

        $fila = 2;
        foreach ($data as $item) {
            $col = 1;
            foreach ($columnas as $titulo => $valor) {
                $celda = $sheet->getCell([$col, $fila]);
                $v = $valor($item);
                if (in_array($titulo, $comoTexto)) {
                    $celda->setValueExplicit((string) ($v ?? ''), DataType::TYPE_STRING);
                } else {
                    $celda->setValue($v);
                }
                $col++;
            }
            $fila++;
        }

        $ultimaCol = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$ultimaCol}1")->getFont()->setBold(true);
        $sheet->setAutoFilter("A1:{$ultimaCol}1");
        $sheet->freezePane('C2');
        foreach (range(1, count($columnas)) as $c) {
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
        }

        $fileName = 'NOMINA_COLABORADORES_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportarListaColabBajaDatatable(Request $request)
    {
        $data = DB::select('CALL SP_LISTA_EMPLEADOS_BAJA(?, ?, ?, ?)', [
            $this->areaPermitida($request),
            $request->categ_id,
            $request->p_convenio,
            $request->p_regimen
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [
            'LEGAJO',
            'COLABORADOR',
            'DNI',
            'FECHA INGRESO',
            'AREA',
            'CATEGORIA',
            'REGIMEN',
            'HORAS DIARIAS',
            'CONVENIO',
            'ESTADO',
            'FECHA EGRESO',   // Extraído del SP
            'MOTIVO BAJA'     // Extraído del SP
        ];

        $sheet->fromArray($headers, NULL, 'A1');

        // 🔹 Datos
        $row = 2;
        foreach ($data as $item) {
            $sheet->setCellValue("A$row", $item->LEGAJO);
            $sheet->setCellValue("B$row", $item->COLABORADOR);
            $sheet->setCellValue("C$row", $item->DNI);
            $sheet->setCellValue("D$row", $item->FECHA_INGRESO);
            $sheet->setCellValue("E$row", $item->AREA);
            $sheet->setCellValue("F$row", $item->CATEGORIA);
            $sheet->setCellValue("G$row", $item->REGIMEN);
            $sheet->setCellValue("H$row", $item->HORAS_DIARIAS);
            $sheet->setCellValue("I$row", $item->CONVENIO);
            $sheet->setCellValue("J$row", $item->ESTADO);
            $sheet->setCellValue("K$row", $item->FECHA_EGRESO);
            $sheet->setCellValue("L$row", $item->MOTIVO_BAJA);

            $row++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'colaboradores_baja_' . date('Ymd_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$fileName\"");
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');

        exit;
    }

    public function listarCuentasBancarias(Request $request)
    {
        try {
            $legajo = $request->legajo;

            $cuentas = DB::select('CALL SP_LISTAR_CUENTAS_BANCARIAS(?)', [$legajo]);

            return response()->json([
                'success' => true,
                'data' => $cuentas
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function actualizarDatosCuentasBancarias(Request $request)
    {
        try {

            $request->validate([
                'id' => 'required|integer',
                'cbu' => 'nullable|digits:22',
                'numero_cuenta' => 'nullable|string|max:300'
            ]);

            $id = $request->id;
            $cbu = $request->cbu;
            $numeroCuenta = $request->numero_cuenta;

            $resultado = DB::select(
                'CALL SP_EDITAR_DATOS_CUENTAS_BANCARIAS(?, ?, ?, ?)',
                [$id, $numeroCuenta, $cbu, Auth::user()->id]
            );

            if (!empty($resultado)) {
                return response()->json([
                    'success' => $resultado[0]->success,
                    'mensaje' => $resultado[0]->mensaje
                ]);
            }

            return response()->json([
                'success' => 0,
                'mensaje' => 'No se obtuvo respuesta del servidor'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => $e->errors()
            ], 422);
        } catch (\Exception $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => 'Error interno del servidor',
                'error' => $e->getMessage() // opcional (solo debug)
            ], 500);
        }
    }

    public function eliminarCuentaBancaria(Request $request)
    {
        try {
            $request->validate([
                'id' => 'required|integer'
            ]);

            $id = $request->id;

            $resultado = DB::select(
                'CALL SP_ELIMINAR_CUENTA_BANCARIA(?)',
                [$id]
            );

            if (!empty($resultado)) {
                return response()->json([
                    'success' => $resultado[0]->success,
                    'mensaje' => $resultado[0]->mensaje
                ]);
            }

            return response()->json([
                'success' => 0,
                'mensaje' => 'No se obtuvo respuesta del servidor'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => $e->errors()
            ], 422);
        } catch (\Exception $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => 'Error interno del servidor',
                'error' => $e->getMessage() // opcional debug
            ], 500);
        }
    }

    public function crearCuentaBancaria(Request $request)
    {
        try {
            $request->validate([
                'legajo' => 'required|integer',
                'cbu' => 'required|digits:22',
                'banco' => 'required|string|max:100'
            ]);

            $res = DB::select(
                'CALL SP_CREAR_CUENTA_BANCARIA(?, ?, ?, ?, ?)',
                [
                    $request->legajo,
                    $request->numero_cuenta,
                    $request->cbu,
                    $request->banco,
                    Auth::user()->id,
                ]
            );

            if (!empty($res)) {
                return response()->json([
                    'success' => $res[0]->success,
                    'mensaje' => $res[0]->mensaje
                ]);
            }

            return response()->json([
                'success' => 0,
                'mensaje' => 'No se obtuvo respuesta del servidor'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => $e->errors()
            ], 422);
        } catch (\Exception $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => 'Error interno del servidor',
                'error' => $e->getMessage() // opcional debug
            ], 500);
        }
    }

    public function priorizarCuentaBancaria(Request $request)
    {
        try {

            $request->validate([
                'id' => 'required|integer',
                'legajo' => 'required|integer'
            ]);

            $res = DB::select(
                'CALL SP_PRIORIZAR_CUENTA_BANCARIA(?, ?)',
                [
                    $request->id,
                    $request->legajo
                ]
            );

            if (!empty($res)) {
                return response()->json([
                    'success' => $res[0]->success,
                    'mensaje' => $res[0]->mensaje
                ]);
            }

            return response()->json([
                'success' => 0,
                'mensaje' => 'No se obtuvo respuesta del servidor'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => $e->errors()
            ], 422);
        } catch (\Exception $e) {

            return response()->json([
                'success' => 0,
                'mensaje' => 'Error interno del servidor',
                'error' => $e->getMessage() // opcional debug
            ], 500);
        }
    }

    public function listarCargaMasiva(Request $request)
    {
        try {
            $areaId    = $this->areaPermitida($request);
            $categId   = $request->categ_id ?: null;
            $convenio  = $request->p_convenio ?: null;
            $regimen   = $request->p_regimen ?: null;
            $uti   = $request->p_uti ?: null;
            $noche   = $request->p_noche ?: null;

            $empleados = DB::select(
                "CALL SP_LISTA_EMPLEADOS_CARGA_MASIVA(?, ?, ?, ?, ?, ?)",
                [$areaId, $categId, $convenio, $regimen, $uti, $noche]
            );

            return response()->json([
                'data' => $empleados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function listarPersonalBaja(Request $request)
    {
        try {
            $areaId    = $this->areaPermitida($request);
            $categId   = $request->categ_id ?: null;
            $convenio  = $request->convenio ?: null;
            $regimen   = $request->p_regimen ?: null;

            $empleados = DB::select(
                "CALL SP_LISTA_EMPLEADOS_BAJA(?, ?, ?, ?)",
                [$areaId, $categId, $convenio, $regimen]
            );

            return response()->json([
                'data' => $empleados
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function verLegajo(Request $request)
    {
        $request->validate(['p_id_personal' => 'required|integer']);
        $id = (int) $request->p_id_personal;

        try {
            $legajo = DB::select('CALL SP_VER_LEGAJO(?)', [$id]);

            if (empty($legajo)) {
                return response()->json(['message' => 'No se encontró el legajo.'], 404);
            }

            $user   = auth()->user();
            $veTodo = in_array($user->rol, ['Administrador/a', 'Coordinador/a L2']);

            // un coordinador solo puede ver legajos de su área
            if (!$veTodo && (int) $legajo[0]->id_area !== (int) $user->area_id) {
                return response()->json(['message' => 'No tenés acceso a este legajo.'], 403);
            }

            return response()->json([
                'data'       => $legajo[0],
                'tramos'     => DB::select('CALL SP_VER_LEGAJO_TRAMOS(?)', [$id]),
                'contactos'  => DB::select('CALL SP_VER_LEGAJO_CONTACTOS(?)', [$id]),
                'familiares' => DB::select('CALL SP_VER_LEGAJO_FAMILIARES(?)', [$id]),
            ]);
        } catch (\Exception $e) {
            Log::error('Ver legajo', ['id_personal' => $id, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo cargar el legajo.'], 500);
        }
    }

    public function verNovedadesLegajo(Request $request)
    {
        $request->validate([
            'p_legajo'      => 'required|integer',
            'p_fecha_desde' => 'nullable|date',
            'p_fecha_hasta' => 'nullable|date',
            'p_liquidada'   => 'nullable|in:0,1',
        ]);

        try {
            $data = DB::select('CALL SP_VER_LEGAJO_NOVEDADES(?, ?, ?, ?)', [
                $request->p_legajo,
                $request->p_liquidada,      // '' → null (ConvertEmptyStringsToNull)
                $request->p_fecha_desde,
                $request->p_fecha_hasta,
            ]);
            return response()->json(['data' => $data]);
        } catch (\Exception $e) {
            Log::error('Novedades legajo', ['legajo' => $request->p_legajo, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudieron cargar las novedades.'], 500);
        }
    }

    public function listarFamiliares(Request $request)
    {
        try {
            $legajo = $request->legajo;
            $familiares = DB::select("CALL SP_LISTAR_FAMILIARES(?)", [$legajo]);

            return response()->json([
                'success' => true,
                'data' => $familiares
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Error al obtener los hijos del colaborador',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function editarFamiliares(Request $request)
    {
        try {
            $idHijo = $request->idHijo;
            $legajo = $request->legajo;
            $nombre = $request->nombre;
            $dni = $request->dni;
            $fechaNacimiento = $request->fechaNacimiento;

            DB::statement("CALL SP_EDITAR_HIJOS(?,?,?,?,?,?)", [$idHijo, $legajo, $nombre, $dni, $fechaNacimiento, Auth::user()->id]);

            return response()->json([
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function quitarFamiliares(Request $request)
    {
        try {
            $idHijo = $request->idHijo;
            $legajo = $request->legajo;

            DB::statement("CALL SP_QUITAR_HIJOS(?,?)", [$idHijo, $legajo]);

            return response()->json([
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function agregarFamiliares(Request $request)
    {
        $datos = $request->validate([
            'legajo' => ['required', 'integer', 'exists:empleados,LEGAJO'],
            'nombre' => ['required', 'string', 'max:250'],
            'dni' => ['required', 'string', 'max:25'],
            'fechaNacimiento' => ['required', 'date'],
        ]);

        try {

            DB::statement(
                "CALL SP_INSERTAR_FAMILIAR(?,?,?,?,?)",
                [
                    $datos['legajo'],
                    $datos['nombre'],
                    'HIJO/A',
                    $datos['dni'],
                    $datos['fechaNacimiento']
                ]
            );

            return response()->json([
                'success' => true,
                'mensaje' => 'Familiar registrado correctamente.'
            ]);
        } catch (\Throwable $e) {

            \Log::error('Error al registrar familiar', [
                'legajo' => $request->legajo,
                'usuario_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'mensaje' => 'No se pudo registrar el familiar.'
            ], 500);
        }
    }

    public function bajaEmpleado(Request $request, $legajo)
    {
        try {

            $fechaBaja = $request->fechaBaja;
            $motivo = $request->motivo;
            $observaciones = $request->observaciones;
            $registrante = Auth::user()->name;

            DB::statement(
                "CALL SP_DAR_BAJA_EMPLEADO(?, ?, ?, ?, ?, ?, @mensaje)",
                [
                    $legajo,
                    $fechaBaja,
                    $motivo,
                    $observaciones,
                    $registrante,
                    Auth::user()->id
                ]
            );

            $res = DB::select("SELECT @mensaje AS mensaje");
            $mensaje = $res[0]->mensaje ?? 'Error desconocido';

            return response()->json([
                'success' => true,
                'mensaje' => $mensaje
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al dar de baja',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function infoMinimaEmpleado($legajo)
    {
        $data = DB::select("CALL SP_INFO_MINIMA_EMPLEADO(?)", [$legajo]);

        return response()->json($data[0] ?? null);
    }

    public function historialNovedades($legajo)
    {
        try {
            $ListaNovedades = DB::select(
                "CALL SP_LISTA_NOVEDADESXCOLABORADOR(?,?,?,?,?)",
                [
                    $legajo,
                    null, // liquidada
                    null, // desde
                    null, // hasta
                    null  // idNovedad
                ]
            );

            return response()->json([
                'data' => $ListaNovedades
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => 'Error al cargar historial',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function listarServiciosxArea($id)
    {
        try {
            $servicios = DB::select(
                'CALL SP_LISTA_SERVICIOS(?)',
                [$id]
            );

            return response()->json($servicios);
        } catch (\Throwable $e) {

            return response()->json([
                'error' => true,
                'mensaje' => 'Error al cargar servicios',
                'detalle' => $e->getMessage()
            ], 500);
        }
    }

    public function show($legajo)
    {
        try {
            $empleadoData = DB::select("CALL SP_VER_LEGAJO(?)", [$legajo]);
            $familiares = DB::select("CALL SP_LISTAR_FAMILIARES(?)", [$legajo]);

            if (!empty($empleadoData)) {
                return response()->json([
                    'success' => true,
                    'data' => $empleadoData[0],
                    'familiares' => $familiares // Enviamos el array de hijos aquí
                ]);
            }

            return response()->json(['success' => false, 'mensaje' => 'No se encontró el legajo']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'mensaje' => $e->getMessage()], 500);
        }
    }

    public function registrarSolicitud(Request $request)
    {
        $request->validate([
            'legajo' => ['required', 'integer'],
        ]);

        $tipoSolicitud = $request->tipoSolicitud;
        $legajo = $request->legajo;
        $registrante = $request->registrante;
        $observ = $request->observ;
        $monto = $request->monto;

        try {

            // VERIFICAR SI TIENE PRÉSTAMO ACTIVO
            $resultado = DB::selectOne(
                "SELECT EXISTS(
                SELECT 1
                FROM prestamos
                WHERE legajo = ?
                AND estado = 1
            ) AS tiene_prestamo",
                [$legajo]
            );

            $tiene_prestamo = (int) $resultado->tiene_prestamo;

            // SI TIENE PRÉSTAMO ACTIVO, NO PERMITIR REGISTRO
            //if ($tiene_prestamo === 1) {

            //  return response()->json([
            //    'ok' => false,
            //  'mensaje' => 'El colaborador ya tiene un préstamo activo.'
            //], 409);
            //}

            // REGISTRAR SOLICITUD
            DB::statement(
                "CALL SP_REGISTRAR_SOLICITUD(?, ?, ?, ?, ?, @p_mensaje)",
                [
                    $tipoSolicitud,
                    $legajo,
                    $registrante,
                    $observ,
                    $monto
                ]
            );

            $mensaje = DB::selectOne(
                "SELECT @p_mensaje AS mensaje",
                [],
                false
            );

            $ok = $mensaje->mensaje ===
                'Solicitud registrada correctamente';

            return response()->json([
                'ok' => $ok,
                'mensaje' => $mensaje->mensaje
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error al registrar solicitud',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function listarSolicitudes(Request $request)
    {
        try {
            $fechaDesde = $request->fechaDesde !== '' ? $request->fechaDesde : null;
            $fechaHasta = $request->fechaHasta !== '' ? $request->fechaHasta : null;
            $areaId = $request->area_id !== '' ? $request->area_id : null;
            $estado = $request->estado !== '' ? $request->estado : null;
            $depositado = $request->depositado !== null && $request->depositado !== ''
                ? (int) $request->depositado
                : null;

            $legajo = Auth::user()->legajo ?? null;
            $rol = Auth::user()->rol ?? null;

            $solicitudes = DB::select(
                "CALL SP_LISTA_SOLICITUDES(?, ?, ?, ?, ?, ?, ?)",
                [$fechaDesde, $fechaHasta, $estado, $areaId, $legajo, $rol, $depositado]
            );

            return response()->json([
                'data' => $solicitudes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function exportarSolicitudesExcel(Request $request)
    {
        $fechaDesde = $request->input('fechaDesde'); // 'YYYY-MM-DD' o null
        $fechaHasta = $request->input('fechaHasta');
        $estado     = $request->input('estado');      // string CSV o null (FIND_IN_SET)
        $area       = $request->input('area');        // int o null
        $depositado = $request->input('depositado');  // 0/1 o null

        $rol    = Auth::user()->rol;
        $legajo = ($rol !== 'Administrador/a') ? Auth::user()->legajo : null;

        $resultados = DB::select('CALL SP_LISTA_SOLICITUDES(?, ?, ?, ?, ?, ?, ?)', [
            $fechaDesde,
            $fechaHasta,
            $estado,
            $area,
            $legajo,
            $rol,
            $depositado,
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Solicitudes');

        $encabezados = ['LEGAJO', 'CUIL', 'COLABORADOR', 'CUENTA', 'CBU', 'IMPORTE', 'COMPROBANTE', 'BANCO', 'OBSERVACIONES'];
        $sheet->fromArray($encabezados, null, 'A1');

        // Estilo del header
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->getStyle('A1:I1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $fila = 2;
        foreach ($resultados as $r) {
            // Legajo con padding a 5 dígitos, forzado como texto para no perder los ceros
            $legajoFormateado = str_pad((string) $r->legajo, 5, '0', STR_PAD_LEFT);

            $sheet->setCellValueExplicit('A' . $fila, $legajoFormateado, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B' . $fila, (string) $r->cuil, DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $fila, $r->colaborador);
            // Cuenta y CBU como texto explícito para que Excel no los interprete como número/notación científica
            $sheet->setCellValueExplicit('D' . $fila, (string) $r->numero_cuenta, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E' . $fila, (string) $r->cbu, DataType::TYPE_STRING);
            $sheet->setCellValue('F' . $fila, (float) $r->monto);
            $sheet->setCellValue('G' . $fila, $r->comprobante);
            $sheet->setCellValue('H' . $fila, $r->banco);
            $sheet->setCellValue('I' . $fila, $r->observaciones);

            $fila++;
        }

        // Formato numérico para la columna IMPORTE
        $sheet->getStyle('F2:F' . ($fila - 1))
            ->getNumberFormat()
            ->setFormatCode('0.00');

        // Auto-ancho de columnas
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $nombreArchivo = 'Solicitudes_' . now()->format('Y-m-d_His') . '.xlsx';

        $writer = new Xlsx($spreadsheet);

        $tempPath = tempnam(sys_get_temp_dir(), 'solicitudes_');
        $writer->save($tempPath);

        return response()->download($tempPath, $nombreArchivo)->deleteFileAfterSend(true);
    }

    public function aprobarSolicitud(Request $request)
    {
        try {

            DB::beginTransaction();

            foreach ($request->ids as $idSolicitud) {

                DB::statement(
                    "CALL SP_APROBAR_SOLICITUD(?, ?, @p_msj)",
                    [
                        $idSolicitud,
                        auth()->id()
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'mensaje' => 'Solicitudes aprobadas correctamente'
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al aprobar solicitudes',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function rechazarSolicitud(Request $request)
    {
        try {

            DB::beginTransaction();

            foreach ($request->ids as $idSolicitud) {

                DB::statement(
                    "CALL SP_RECHAZAR_SOLICITUD(?, @p_msj)",
                    [
                        $idSolicitud
                    ]
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'mensaje' => 'Solicitudes rechazadas correctamente'
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al rechazar solicitudes',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function anularSolicitud(Request $request)
    {
        try {
            $request->validate([
                'idSolicitud' => 'required|integer'
            ]);

            $idSolicitud = $request->idSolicitud;
            $id = Auth::user()->id;

            DB::statement("CALL SP_ANULAR_SOLICITUD(?,?, @p_msj)", [$idSolicitud, $id]);

            $mensaje = DB::selectOne("SELECT @p_msj as mensaje");

            return response()->json([
                'ok' => true,
                'mensaje' => $mensaje->mensaje
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'Error al anular solicitud',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function depositarAdelantos(Request $request)
    {
        $ids = $request->input('ids');

        if (!$ids || count($ids) == 0) {
            return response()->json([
                'success' => false,
                'mensaje' => 'No se seleccionaron solicitudes'
            ]);
        }

        DB::beginTransaction();

        try {
            foreach ($ids as $id) {
                DB::statement('CALL SP_DEPOSITAR_SOLICITUDES_ADELANTOS(?,?)', [$id, Auth::user()->id]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'mensaje' => 'Depósitos realizados correctamente'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al depositar',
                'error' => $e->getMessage()
            ]);
        }
    }

    public function verMiLegajo()
    {
        try {
            $legajo = Auth::user()->legajo;

            if (!$legajo) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'El usuario no tiene un legajo asignado'
                ], 400);
            }

            $empleadoData = DB::select("CALL SP_VER_LEGAJO(?)", [$legajo]);
            DB::statement("SET @dummy = 1");


            if (empty($empleadoData)) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'No se encontró el legajo'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $empleadoData[0]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Error al obtener el legajo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function actualizarMiLegajo(Request $request)
    {
        try {

            $legajo = Auth::user()->legajo;
            $reqs = $request->req_alimenticios ?? [];
            $observ = $request->req_alimenticio_otro ?? '';

            DB::statement("CALL SP_ACTUALIZAR_MI_LEGAJO(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
                $legajo,
                $request->correo,
                $request->telefono,
                $request->domicilio,
                $request->localidad,
                $request->estadoCivil,
                $request->genero,
                $request->personaEmerg1,
                $request->telefEmerg1,
                $request->parentesco1,
                $request->personaEmerg2,
                $request->telefEmerg2,
                $request->parentesco2,
                $request->padre,
                $request->madre
            ]);

            DB::statement("CALL SP_LIMPIAR_REQ_ALIMENTICIOS(?)", [
                $legajo
            ]);

            foreach ($reqs as $r) {
                $obs = ($r == 12) ? $observ : '';
                DB::statement(
                    "CALL SP_REGISTRAR_REQUERIMIENTO_ALIMENTARIO(?,?,?)",
                    [$r, $legajo, $obs]
                );
            }

            return response()->json([
                'success' => true,
                'mensaje' => 'Legajo actualizado correctamente'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function actualizarFotoLegajo(Request $request)
    {
        $request->validate([
            'foto' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048'
            ]
        ]);

        $legajo = Auth::user()->legajo;
        $rutaNueva = null;

        // Obtener empleado y fotografía actual
        $empleado = DB::table('empleados')
            ->where('LEGAJO', $legajo)
            ->first(['url_foto_legajo']);

        if (!$empleado) {
            return response()->json([
                'success' => false,
                'mensaje' => 'No se encontró el legajo del colaborador.'
            ], 404);
        }

        try {

            // Guardar nueva fotografía
            $rutaNueva = $request->file('foto')
                ->store('legajos/fotos', 'public');

            if (!$rutaNueva) {
                throw new \RuntimeException(
                    'No se pudo almacenar la fotografía.'
                );
            }

            // Actualizar únicamente la ruta de la fotografía
            DB::table('empleados')
                ->where('LEGAJO', $legajo)
                ->update([
                    'url_foto_legajo' => $rutaNueva
                ]);
        } catch (\Throwable $e) {

            // Si falla la actualización, eliminar archivo nuevo
            if ($rutaNueva) {
                Storage::disk('public')->delete($rutaNueva);
            }

            Log::error('Error al actualizar foto de legajo', [
                'legajo' => $legajo,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'mensaje' => 'No se pudo actualizar la fotografía.'
            ], 500);
        }

        // Eliminar fotografía anterior después de actualizar la BD
        if (
            $empleado->url_foto_legajo &&
            $empleado->url_foto_legajo !== $rutaNueva &&
            str_starts_with(
                $empleado->url_foto_legajo,
                'legajos/fotos/'
            )
        ) {
            try {
                Storage::disk('public')
                    ->delete($empleado->url_foto_legajo);
            } catch (\Throwable $e) {
                Log::warning('No se pudo eliminar la fotografía anterior', [
                    'error' => $e->getMessage()
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'mensaje' => 'Fotografía actualizada correctamente.',
            'foto_url' => Storage::disk('public')->url($rutaNueva)
        ]);
    }

    public function obtenerFotoLegajo()
    {
        $legajo = Auth::user()->legajo;

        $ruta = DB::table('empleados')
            ->where('LEGAJO', $legajo)
            ->value('url_foto_legajo');

        return response()->json([
            'success' => true,
            'foto_url' => $ruta
                ? Storage::disk('public')->url($ruta)
                : null
        ]);
    }

    public function actualizarLegajoColaborador(Request $request, $legajo)
    {

        $reqs = $request->req_alimenticios ?? [];
        $observ = $request->req_alimenticio_otro ?? '';

        try {

            DB::statement("CALL SP_ACTUALIZAR_LEGAJO_COLABORADOR(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", [
                $legajo,
                $request->dni,
                $request->cuil,
                $request->colaborador,
                $request->fechaIngreso,
                $request->correo,
                $request->telefono,
                $request->domicilio,
                $request->localidad,
                $request->estado_civil,
                $request->genero,
                $request->obra_social_id,
                $request->descrip_titulo,
                $request->mat_prof,
                $request->personaEmerg1,
                $request->telefEmerg1,
                $request->parentesco1,
                $request->personaEmerg2,
                $request->telefEmerg2,
                $request->parentesco2,
                $request->padre,
                $request->madre,
                $request->tipo_contrato,
                $request->area_id,
                $request->servicio_id,
                $request->posee_convenio,
                $request->categoria_id,
                $request->rol_interno_id,
                $request->regimen_horas,
                $request->horas_diarias,
                $request->es_coordinador,
                $request->es_afiliado,
                $request->uti,
                $request->noche,
                $request->fechaNacimiento,
                Auth::user()->id,
            ]);

            DB::statement("CALL SP_LIMPIAR_REQ_ALIMENTICIOS(?)", [
                $legajo
            ]);

            foreach ($reqs as $r) {
                $obs = ($r == 12) ? $observ : '';
                DB::statement(
                    "CALL SP_REGISTRAR_REQUERIMIENTO_ALIMENTARIO(?,?,?)",
                    [$r, $legajo, $obs]
                );
            }

            return response()->json([
                'success' => true,
                'mensaje' => 'Legajo actualizado correctamente'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al actualizar el legajo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function listarUsuarios(Request $request)
    {
        $area = $request->input('area');     // puede venir null
        $estado = $request->input('estado'); // puede venir null

        $usuarios = DB::select('CALL SP_LISTA_USUARIOS(?, ?)', [
            $area,
            $estado
        ]);

        return response()->json([
            'data' => $usuarios
        ]);
    }

    private const ROLES_USUARIO = ['Administrador/a', 'Coordinador/a', 'Coordinador/a L2', 'Supervisor/a Calidad', 'Colaborador/a'];

    /** Deja constancia en log_transactions. Si el log falla se informa, pero no frena la operación. */
    private function registrarLogUsuario(Request $request, string $accion, $idUsuario, string $mensaje): void
    {
        try {
            DB::statement('CALL SP_REGISTRAR_LOG(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                auth()->id(),
                'RRHH',
                'ADMINISTRAR_USUARIOS',
                $accion,
                'users',
                $idUsuario,
                mb_substr(auth()->user()->name . ' ' . $mensaje, 0, 1000),
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function crearUsuario(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'legajo'   => 'required|integer',
            'username' => 'nullable|string|max:255',
            'password' => 'required|string',
            'rol'      => ['required', Rule::in(self::ROLES_USUARIO)],
            'area'     => 'required|integer',
        ]);

        try {

            $name = $request->name;
            $legajo = $request->legajo;
            $username = $request->username ?: $legajo;
            $password = bcrypt($request->password);
            $rol = $request->rol;
            $area = $request->area;

            DB::statement('CALL SP_REGISTRAR_USUARIO(?, ?, ?, ?, ?, ?, @p_mensaje)', [
                $name,
                $legajo,
                $username,
                $password,
                $rol,
                $area
            ]);

            $resultado = DB::select('SELECT @p_mensaje as mensaje');
            $mensaje = $resultado[0]->mensaje ?? 'ERROR';

            if ($mensaje !== 'OK') {
                return response()->json([
                    'ok' => false,
                    'mensaje' => $mensaje
                ], 400);
            }

            $this->registrarLogUsuario(
                $request,
                'ALTA',
                DB::table('users')->where('legajo', $legajo)->value('id'),
                "creó el usuario {$username} (legajo {$legajo}) con rol {$rol}"
            );

            return response()->json([
                'ok' => true,
                'mensaje' => 'Usuario creado correctamente'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error en el servidor',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function obtener($legajo)
    {
        $usuario = DB::table('users')
            ->where('legajo', $legajo)
            ->first(['name', 'legajo', 'username', 'rol', 'area_id']);

        return response()->json($usuario);
    }

    public function actualizar(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'legajo'   => 'required|integer',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string',
            'rol'      => ['required', Rule::in(self::ROLES_USUARIO)],
            'area'     => 'required|integer',
        ]);

        $anterior = DB::table('users')->where('legajo', $request->legajo)->first(['id', 'username', 'rol', 'area_id']);

        if (!$anterior) {
            return response()->json(['ok' => false, 'mensaje' => 'El usuario no existe.'], 404);
        }

        try {

            $data = [
                'name' => $request->name,
                'username' => $request->username ?: $request->legajo,
                'rol' => $request->rol,
                'area_id' => $request->area
            ];

            // solo actualiza password si viene
            if ($request->password) {
                $data['password'] = bcrypt($request->password);
            }

            DB::table('users')
                ->where('legajo', $request->legajo)
                ->update($data);

            $cambios = [];
            if ($anterior->rol !== $data['rol']) $cambios[] = "rol \"{$anterior->rol}\" → \"{$data['rol']}\"";
            if ((int) $anterior->area_id !== (int) $data['area_id']) $cambios[] = "área {$anterior->area_id} → {$data['area_id']}";
            if ((string) $anterior->username !== (string) $data['username']) $cambios[] = "usuario \"{$anterior->username}\" → \"{$data['username']}\"";
            if (isset($data['password'])) $cambios[] = 'contraseña restablecida';

            $this->registrarLogUsuario(
                $request,
                'MODIFICACION',
                $anterior->id,
                "modificó el usuario del legajo {$request->legajo}: " . ($cambios ? implode(', ', $cambios) : 'datos generales')
            );

            return response()->json([
                'ok' => true,
                'mensaje' => 'Usuario actualizado correctamente'
            ]);
        } catch (\Exception $e) {
            Log::error('Actualizar usuario', ['legajo' => $request->legajo, 'error' => $e->getMessage()]);

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error al actualizar'
            ], 500);
        }
    }

    public function baja(Request $request)
    {
        try {

            $legajo = $request->legajo;
            $id = Auth::user()->id;

            DB::statement('CALL SP_BAJA_USUARIO(?,?, @p_mensaje)', [$legajo, $id]);

            $resultado = DB::select('SELECT @p_mensaje as mensaje');
            $mensaje = $resultado[0]->mensaje ?? 'ERROR';

            if ($mensaje !== 'OK') {
                return response()->json([
                    'ok' => false,
                    'mensaje' => $mensaje
                ], 400);
            }

            return response()->json([
                'ok' => true,
                'mensaje' => 'Usuario dado de baja correctamente'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'ok' => false,
                'mensaje' => 'Error al dar de baja'
            ], 500);
        }
    }

    public function listaRequerimientos()
    {
        $data = DB::table('requerimientos_alimenticios')
            ->orderBy('id')
            ->get();

        return response()->json($data);
    }

    public function obtenerReqAlimenticios($legajo)
    {
        $data = DB::select(
            "CALL SP_LISTAR_REQ_ALIMENTICIOS_COLAB(?)",
            [$legajo]
        );

        return response()->json($data);
    }

    public function registraNuevaOs(Request $request)
    {
        try {
            $nombre = $request->input('nombreOs');
            $codigo = $request->input('codigoOs');

            DB::statement('CALL SP_CREAR_OBRA_SOCIAL(?, ?, ?)', [
                $nombre,
                $codigo,
                Auth::user()->id
            ]);

            return response()->json([
                'success' => true,
                'mensaje' => 'Obra social registrada correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Error al registrar la obra social',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function verObraSocial($id)
    {
        $obraSocial = DB::select(
            'CALL SP_VER_OBRA_SOCIAL(?)',
            [$id]
        );

        if (empty($obraSocial)) {
            return response()->json(['error' => 'Obra social no encontrada'], 404);
        }

        return response()->json($obraSocial[0]);
    }

    public function editarObraSocial(Request $request)
    {
        try {

            $request->validate([
                'idOs' => 'required|integer',
                'nombreOsEdit' => 'required|string|max:500',
                'codigoOsEdit' => 'required|string|max:255',
            ]);

            DB::statement('CALL SP_MODIFICAR_OBRA_SOCIAL(?, ?, ?)', [
                $request->idOs,
                $request->nombreOsEdit,
                $request->codigoOsEdit
            ]);

            return response()->json([
                'success' => true,
                'mensaje' => 'Obra social actualizada correctamente'
            ]);
        } catch (\Exception $e) {

            \Log::error('Error al editar obra social', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'mensaje' => 'Error al actualizar la obra social',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function enviarIngresoAsistencia(Request $request)
    {
        try {
            $fechaHora = now();

            $request->validate([
                'turno' => 'required|string|max:20',
                'servicio' => 'required|string|max:100',
                'latitud' => 'required',
                'longitud' => 'required',
            ]);

            DB::statement("CALL SP_INGRESO_ASISTENCIA(?,?,?,?,?,?,?, @p_msj)", [
                Auth::user()->id,
                $request->turno,
                $request->servicio,
                $request->latitud,
                $request->longitud,
                $request->ip(),
                $fechaHora->format('Y-m-d H:i:s'),
            ]);

            $mensaje = DB::selectOne(
                "SELECT @p_msj as mensaje"
            );

            $success = $mensaje->mensaje === 'Ingreso marcado correctamente.';

            return response()->json([
                'success' => $success,
                'message' => $mensaje->mensaje,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar el ingreso.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function enviarEgresoAsistencia(Request $request)
    {
        try {
            $fechaHora = now();

            $request->validate([
                'turno' => 'required|string|max:20',
                'servicio' => 'required|string|max:100',
                'latitud' => 'required',
                'longitud' => 'required'
            ]);

            DB::statement("CALL SP_EGRESO_ASISTENCIA(?,?,?,?,?,?,?,@p_msj)", [
                Auth::user()->id,
                $request->turno,
                $request->servicio,
                $request->latitud,
                $request->longitud,
                $request->ip(),
                $fechaHora->format('Y-m-d H:i:s'),
            ]);

            $mensaje = DB::selectOne(
                "SELECT @p_msj as mensaje"
            );

            $success = $mensaje->mensaje === 'Egreso marcado correctamente.';

            return response()->json([
                'success' => $success,
                'message' => $mensaje->mensaje,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar el egreso.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function obtenerAreasSelector()
    {
        $areas = DB::select("SELECT id_area, nombre FROM areas WHERE estado = 1");
        return response()->json(["data" => $areas]);
    }

    public function obtenerTiposContrato()
    {
        $contratos = DB::select("SELECT nombre FROM tipos_contratos WHERE estado = 1");
        return response()->json(["data" => $contratos]);
    }

    public function obtenerServiciosPersonal()
    {
        $contratos = DB::select("SELECT id_servicios, nombre FROM servicios WHERE estado = 1 ORDER BY nombre ASC");
        return response()->json(["data" => $contratos]);
    }

    public function guardarEdicionLegajo(Request $request)
    {
        // editar legajos: solo administración/RRHH
        if (auth()->user()->rol !== 'Administrador/a') {
            return response()->json(['message' => 'No tenés permiso para editar legajos.'], 403);
        }

        $request->validate([
            'idPersonal'        => 'required|integer',
            'idVinculo'         => 'nullable|integer',
            'idTramo'           => 'nullable|integer',
            'tipoVinculo'       => 'nullable|in:DEPENDENCIA,MONOTRIBUTISTA,MEDICO,EXTERNO',
            'nombre'            => 'required|string|max:255',
            'apellido'          => 'required|string|max:255',
            'dni'               => 'required|digits_between:7,8',
            'cuil'              => 'nullable|digits:11',
            'fechaNacimiento'   => 'nullable|date',
            'telefono'          => 'nullable|string|max:20',
            'correoElectronico' => 'nullable|email|max:255',
            'domicilio'         => 'nullable|string|max:512',
            'localidad'         => 'nullable|string|max:255',
            'estadoCivil'       => 'nullable|string|max:128',
            'genero'            => 'nullable|string|max:25',
            'titulo'            => 'nullable|in:SI,NO',
            'descripcionTitulo' => 'nullable|string|max:255',
            'matricula'         => 'nullable|string|max:50',
            'fechaIngreso'      => 'nullable|date',
            'fechaFinPrueba'    => 'nullable|date',
            'fechaEgreso'       => 'nullable|date',
            'motivoBaja'        => 'nullable|string|max:50',
            'observBaja'        => 'nullable|string|max:1000',
            'puestoTrabajo'     => 'nullable|integer',
            'idArea'            => 'nullable|integer',
            'idServicio'        => 'nullable|integer',
            'categoria'         => 'nullable|integer',
            'regimen'           => 'nullable|integer',
            'horasDiarias'      => 'nullable|numeric',
            'tipoContratoDep'   => 'nullable|string|max:45',
            'obraSocial'        => 'nullable|integer',
            'convenio'          => 'nullable|in:SANIDAD,FUERA DE CONVENIO',
            'sindicato'         => 'nullable|in:SI,NO',
            'tipoContratoExt'   => 'nullable|string|max:45',
            'servicioExterno'   => 'nullable|integer',
            'razonSocial'       => 'nullable|string|max:255',
            'idContacto.*'           => 'nullable|integer',
            'nombreEmergencia.*'     => 'nullable|string|max:255',
            'telefonoEmergencia.*'   => 'nullable|string|max:20',
            'parentescoEmergencia.*' => 'nullable|string|max:45',
            'contactoEliminado.*'    => 'integer',
            'idFamiliar.*'                 => 'nullable|integer',
            'familiarNombrePersonal.*'     => 'nullable|string|max:255',
            'familiarDniPersonal.*'        => 'nullable|digits_between:7,8',
            'familiarNacimientoPersonal.*' => 'nullable|date',
            'familiarParentescoPersonal.*' => 'nullable|string|max:45',
            'familiarEliminado.*'          => 'integer',
        ]);

        $idPersonal = (int) $request->idPersonal;
        $audit = [auth()->id(), $request->ip(), substr((string) $request->userAgent(), 0, 512)];

        try {
            DB::transaction(function () use ($request, $idPersonal, $audit) {

                // 1) Persona
                DB::statement('CALL SP_EDITAR_PERSONAL(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                    $idPersonal,
                    $request->nombre,
                    $request->apellido,
                    $request->dni,
                    $request->cuil,
                    $request->fechaNacimiento,
                    $request->telefono,
                    $request->correoElectronico,
                    $request->domicilio,
                    $request->localidad,
                    $request->estadoCivil,
                    $request->genero,
                    $request->titulo,
                    $request->descripcionTitulo,
                    $request->matricula,
                    ...$audit,
                ]);

                // 2) Vínculo
                if ($request->idVinculo) {
                    DB::statement('CALL SP_EDITAR_VINCULO(?,?,?,?,?,?,?,?,?,?)', [
                        $request->idVinculo,
                        $idPersonal,
                        $request->fechaIngreso,
                        $request->fechaFinPrueba,
                        $request->fechaEgreso,
                        $request->motivoBaja,
                        $request->observBaja,
                        ...$audit,
                    ]);

                    // 3) Tramo o contratación externa
                    if ($request->tipoVinculo === 'DEPENDENCIA' && $request->idTramo) {
                        DB::statement('CALL SP_EDITAR_TRAMO_DEPENDENCIA(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                            $request->idTramo,
                            $request->idVinculo,
                            $request->puestoTrabajo,
                            $request->idArea,
                            $request->idServicio,
                            $request->categoria,
                            $request->regimen,
                            $request->horasDiarias,
                            $request->tipoContratoDep,
                            $request->obraSocial,
                            $request->convenio,
                            $request->sindicato === 'SI' ? 1 : 0,
                            ...$audit,
                        ]);
                    } elseif ($request->tipoVinculo && $request->tipoVinculo !== 'DEPENDENCIA') {
                        DB::statement('CALL SP_EDITAR_VINCULO_MED_MONOTRIBUT(?,?,?,?,?,?,?)', [
                            $request->idVinculo,
                            $request->servicioExterno,
                            $request->razonSocial,
                            $request->tipoContratoExt,
                            ...$audit,
                        ]);
                    }
                }

                // 4) Contactos: primero los quitados, después editados y nuevos
                foreach ((array) $request->contactoEliminado as $idContacto) {
                    DB::statement('CALL SP_BAJA_CONTACTO_PERSONAL(?,?)', [$idContacto, $idPersonal]);
                }
                foreach ((array) $request->nombreEmergencia as $i => $nombre) {
                    if (trim((string) $nombre) === '') continue;
                    $id = $request->idContacto[$i] ?? null;
                    $tel = $request->telefonoEmergencia[$i] ?? null;
                    $par = $request->parentescoEmergencia[$i] ?? null;

                    if ($id) {
                        DB::statement('CALL SP_EDITAR_CONTACTO_PERSONAL(?,?,?,?,?)', [$id, $idPersonal, $nombre, $tel, $par]);
                    } else {
                        DB::statement('CALL SP_ALTA_CONTACTO_PERSONAL(?,?,?,?,?,?,?)', [$idPersonal, $nombre, $tel, $par, ...$audit]);
                    }
                }

                // 5) Familiares: primero los quitados (así no chocan por DNI), después editados y nuevos
                foreach ((array) $request->familiarEliminado as $idFamiliar) {
                    DB::statement('CALL SP_BAJA_FAMILIAR_PERSONAL(?,?)', [$idFamiliar, $idPersonal]);
                }
                foreach ((array) $request->familiarNombrePersonal as $i => $nombre) {
                    if (trim((string) $nombre) === '') continue;
                    $id  = $request->idFamiliar[$i] ?? null;
                    $dni = $request->familiarDniPersonal[$i] ?? null;
                    $nac = $request->familiarNacimientoPersonal[$i] ?? null;
                    $par = $request->familiarParentescoPersonal[$i] ?? null;

                    if ($id) {
                        DB::statement('CALL SP_EDITAR_FAMILIAR_PERSONAL(?,?,?,?,?,?)', [$id, $idPersonal, $nombre, $dni, $nac, $par]);
                    } else {
                        DB::statement('CALL SP_ALTA_FAMILIAR_PERSONAL(?,?,?,?,?,?,?,?)', [$idPersonal, $nombre, $dni, $nac, $par, ...$audit]);
                    }
                }
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Edición de legajo', ['id_personal' => $idPersonal, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo guardar el legajo.'], 500);
        }

        return response()->json(['message' => 'Legajo actualizado.']);
    }

    public function asignarPuestoTramo(Request $request)
    {
        if (auth()->user()->rol !== 'Administrador/a') {
            return response()->json(['message' => 'No tenés permiso para asignar puestos.'], 403);
        }

        $request->validate([
            'idTramo'  => 'required|integer',
            'idPuesto' => 'nullable|integer',
        ]);

        try {
            DB::statement('CALL SP_ASIGNAR_PUESTO_TRAMO(?, ?, ?, ?, ?)', [
                $request->idTramo,
                $request->idPuesto,
                auth()->id(),
                $request->ip(),
                substr((string) $request->userAgent(), 0, 512),
            ]);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Asignar puesto', ['id_tramo' => $request->idTramo, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo asignar el puesto.'], 500);
        }

        return response()->json(['message' => 'Puesto asignado.']);
    }

    public function listarPrestamosLegajo(Request $request)
    {
        $request->validate([
            'legajo' => 'required|integer',
            'estado' => 'nullable|in:0,1',
        ]);

        try {
            $estado = $request->filled('estado') ? (int) $request->estado : null;
            $rows = DB::select('CALL SP_VER_LEGAJO_PRESTAMOS(?, ?)', [(int) $request->legajo, $estado]);
            return response()->json(['data' => $rows]);
        } catch (\Throwable $e) {
            Log::error('listarPrestamosLegajo: ' . $e->getMessage());
            return response()->json(['message' => 'No se pudieron cargar los préstamos.'], 500);
        }
    }

    public function listarCuotasPrestamo(Request $request)
    {
        $request->validate([
            'legajo'      => 'required|integer',
            'id_prestamo' => 'required|integer',
        ]);

        try {
            $rows = DB::select('CALL SP_VER_LEGAJO_PRESTAMO_CUOTAS(?, ?)', [
                (int) $request->legajo,
                (int) $request->id_prestamo,
            ]);
            return response()->json(['data' => $rows]);
        } catch (\Throwable $e) {
            Log::error('listarCuotasPrestamo: ' . $e->getMessage());
            return response()->json(['message' => 'No se pudieron cargar las cuotas.'], 500);
        }
    }

    public function cambiarCondicionVinculo(Request $request)
    {
        if (auth()->user()->rol !== 'Administrador/a') {
            return response()->json(['message' => 'No tenés permiso para modificar condiciones.'], 403);
        }

        $request->validate([
            'idVinculo' => 'required|integer',
            'condicion' => 'required|in:UTI,NOCHE',
            'activo'    => 'required|in:0,1',
        ]);

        try {
            DB::transaction(function () use ($request) {
                DB::statement('CALL SP_CAMBIAR_CONDICION_VINCULO(?, ?, ?, ?, ?, ?)', [
                    $request->idVinculo,
                    $request->condicion,
                    $request->activo,
                    auth()->id(),
                    $request->ip(),
                    substr((string) $request->userAgent(), 0, 512),
                ]);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Cambiar condición', ['id_vinculo' => $request->idVinculo, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'No se pudo guardar la condición.'], 500);
        }

        return response()->json(['message' => 'Condición actualizada.']);
    }

    public function actualizarCampoLegajo(Request $request)
    {
        $permitidos = ['Administrador/a', 'Coordinador/a', 'Coordinador/a L2'];

        if (!in_array(auth()->user()->rol, $permitidos)) {
            return response()->json(['message' => 'No tenés permiso para editar legajos.'], 403);
        };

        $camposPersonal = [
            'nombre',
            'apellido',
            'dni',
            'cuil',
            'fecha_nacimiento',
            'telefono',
            'correo',
            'domicilio',
            'localidad',
            'estado_civil',
            'genero',
            'titulo',
            'descripcion_titulo',
            'matricula'
        ];
        $camposTramo    = [
            'id_area',
            'id_servicio',
            'id_categoria',
            'regimen',
            'tipo_contrato',
            'id_obra_social',
            'convenio',
            'afiliado'
        ];

        $request->validate([
            'tabla'      => 'required|in:personal,tramo',
            'campo'      => 'required|string',
            'valor'      => 'nullable|string|max:512',
            'idPersonal' => 'required_if:tabla,personal|nullable|integer',
            'idTramo'    => 'required_if:tabla,tramo|nullable|integer',
            'horas'      => 'nullable|numeric',
        ]);

        $tabla = $request->tabla;
        $campo = $request->campo;
        $valor = $request->valor;

        $idDato = $tabla === 'personal' ? $request->idPersonal : $request->idTramo;
        if (!AccesoLegajos::puede($request->user(), $tabla, $idDato)) {
            return response()->json(['message' => 'No tenés acceso a este legajo.'], 403);
        }

        if (($tabla === 'personal' && !in_array($campo, $camposPersonal))
            || ($tabla === 'tramo' && !in_array($campo, $camposTramo))
        ) {
            return response()->json(['message' => 'Campo no editable.'], 422);
        }

        // validaciones que conviene hacer antes de llegar a la base
        if ($campo === 'correo' && $valor && !filter_var($valor, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'El correo no tiene un formato válido.'], 422);
        }
        if (in_array($campo, ['nombre', 'apellido']) && $valor) {
            $valor = mb_strtoupper(trim($valor));
        }

        $audit = [auth()->id(), $request->ip(), substr((string) $request->userAgent(), 0, 512)];
        $servicioLimpiado = 0;

        try {
            DB::transaction(function () use ($request, $tabla, $campo, $valor, $audit, &$servicioLimpiado) {
                if ($tabla === 'personal') {
                    DB::statement('CALL SP_ACTUALIZAR_CAMPO_PERSONAL(?, ?, ?, ?, ?, ?)', [
                        $request->idPersonal,
                        $campo,
                        $valor,
                        ...$audit,
                    ]);
                } else {
                    DB::statement('CALL SP_ACTUALIZAR_CAMPO_TRAMO(?, ?, ?, ?, ?, ?, ?, @servicio_limpiado)', [
                        $request->idTramo,
                        $campo,
                        $valor,
                        $request->horas,
                        ...$audit,
                    ]);
                    $servicioLimpiado = (int) DB::selectOne('SELECT @servicio_limpiado AS v')->v;
                }
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }
            Log::error('Actualizar campo de legajo', [
                'tabla' => $tabla,
                'campo' => $campo,
                'error' => $e->getMessage(),
            ]);
            return response()->json(['message' => 'No se pudo guardar el cambio.'], 500);
        }

        return response()->json([
            'message'           => 'Guardado.',
            'valor'             => in_array($campo, ['nombre', 'apellido']) ? $valor : null,
            'servicio_limpiado' => $servicioLimpiado,
        ]);
    }

    private function errorSpPuestoTramo(QueryException $e, string $contexto, string $mensaje)
    {
        if (($e->errorInfo[0] ?? null) === '45000') {
            return response()->json(['mensaje' => $e->errorInfo[2]], 422);
        }
        Log::error($contexto, ['error' => $e->getMessage()]);
        return response()->json(['mensaje' => $mensaje], 500);
    }

    private function auditoria(Request $request): array
    {
        return [auth()->id(), $request->ip(), substr($request->userAgent() ?? '', 0, 512)];
    }

    public function listarPuestosLegajo($id_personal)
    {
        $data = DB::select('CALL SP_VER_LEGAJO_PUESTOS(?)', [(int) $id_personal]);
        return response()->json(['data' => $data]);
    }

    public function agregarPuestoTramo(Request $request)
    {
        // mismo chequeo de permisos que la edición del legajo
        $request->validate([
            'id_tramo'    => 'required|integer',
            'id_puesto'   => 'required|integer',
            'id_area'     => 'required|integer',
            'id_servicio' => 'nullable|integer',
            'fecha_desde' => 'nullable|date',
        ]);

        try {
            $id = DB::transaction(function () use ($request) {
                DB::statement(
                    'CALL SP_AGREGAR_PUESTO_TRAMO(?, ?, ?, ?, ?, ?, ?, ?, @id_pt)',
                    array_merge([
                        (int) $request->id_tramo,
                        (int) $request->id_puesto,
                        (int) $request->id_area,
                        $request->filled('id_servicio') ? (int) $request->id_servicio : null,
                        $request->input('fecha_desde') ?: null,
                    ], $this->auditoria($request))
                );
                return (int) DB::selectOne('SELECT @id_pt AS id')->id;
            });

            return response()->json(['ok' => true, 'id' => $id, 'mensaje' => 'Puesto agregado.']);
        } catch (QueryException $e) {
            return $this->errorSp($e, 'agregarPuestoTramo', 'No se pudo agregar el puesto.');
        }
    }

    public function actualizarCampoPuestoTramo(Request $request)
    {
        $request->validate([
            'id'    => 'required|integer',
            'campo' => 'required|in:puesto,area,servicio,fecha_desde',
            'valor' => 'nullable|string|max:255',
        ]);

        $columna = [
            'puesto'      => 'id_puesto',
            'area'        => 'id_area',
            'servicio'    => 'id_servicio',
            'fecha_desde' => 'fecha_desde',
        ][$request->campo];

        try {
            $limpiado = DB::transaction(function () use ($request, $columna) {
                DB::statement(
                    'CALL SP_ACTUALIZAR_CAMPO_PUESTO_TRAMO(?, ?, ?, ?, ?, ?, @limpiado)',
                    array_merge([(int) $request->id, $columna, $request->valor], $this->auditoria($request))
                );
                return (int) DB::selectOne('SELECT @limpiado AS l')->l;
            });

            return response()->json(['ok' => true, 'servicio_limpiado' => $limpiado]);
        } catch (QueryException $e) {
            return $this->errorSp($e, 'actualizarCampoPuestoTramo', 'No se pudo guardar el cambio.');
        }
    }

    public function cerrarPuestoTramo(Request $request)
    {
        $request->validate([
            'id'          => 'required|integer',
            'fecha_hasta' => 'nullable|date',
        ]);

        try {
            DB::transaction(fn() => DB::statement(
                'CALL SP_CERRAR_PUESTO_TRAMO(?, ?, ?, ?, ?)',
                array_merge([(int) $request->id, $request->input('fecha_hasta') ?: null], $this->auditoria($request))
            ));
            return response()->json(['ok' => true, 'mensaje' => 'Puesto cerrado.']);
        } catch (QueryException $e) {
            return $this->errorSp($e, 'cerrarPuestoTramo', 'No se pudo cerrar el puesto.');
        }
    }

    public function quitarPuestoTramo(Request $request)
    {
        $request->validate(['id' => 'required|integer']);

        try {
            DB::transaction(fn() => DB::statement(
                'CALL SP_QUITAR_PUESTO_TRAMO(?, ?, ?, ?)',
                array_merge([(int) $request->id], $this->auditoria($request))
            ));
            return response()->json(['ok' => true, 'mensaje' => 'Puesto quitado.']);
        } catch (QueryException $e) {
            return $this->errorSp($e, 'quitarPuestoTramo', 'No se pudo quitar el puesto.');
        }
    }

    public function previaBaja($id_vinculo)
    {
        if (auth()->user()->rol !== 'Administrador/a') {
            return response()->json(['message' => 'No tenés permiso para registrar bajas.'], 403);
        }

        $previa = DB::select('CALL SP_PREVIA_BAJA_PERSONAL(?)', [$id_vinculo]);

        if (empty($previa)) {
            return response()->json(['message' => 'El vínculo no existe.'], 404);
        }

        return response()->json(['data' => $previa[0]]);
    }

    public function registrarBaja(Request $request)
    {
        $request->validate([
            'id_vinculo'   => 'required|integer',
            'fecha_egreso' => 'required|date_format:Y-m-d',
            'motivo'       => 'required|string|max:50',
            'observacion'  => 'nullable|string|max:1000',
        ]);

        return $this->ejecutarBaja('CALL SP_BAJA_PERSONAL(?, ?, ?, ?, ?, ?, ?)', [
            $request->id_vinculo,
            $request->fecha_egreso,
            $request->motivo,
            $request->observacion,
            auth()->id(),
            $request->ip(),
            $request->userAgent(),
        ], 'La baja se registró correctamente.');
    }

    public function anularBaja(Request $request)
    {
        $request->validate(['id_vinculo' => 'required|integer']);

        return $this->ejecutarBaja('CALL SP_ANULAR_BAJA_PERSONAL(?, ?, ?, ?)', [
            $request->id_vinculo,
            auth()->id(),
            $request->ip(),
            $request->userAgent(),
        ], 'La baja se anuló correctamente.');
    }

    private function ejecutarBaja(string $sql, array $parametros, string $mensaje)
    {
        try {
            DB::transaction(function () use ($sql, $parametros) {
                DB::statement($sql, $parametros);
            });

            return response()->json(['message' => $mensaje]);
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '45000') {
                return response()->json(['message' => $e->errorInfo[2]], 422);
            }

            Log::error('Baja de personal: ' . $e->getMessage());

            return response()->json(['message' => 'No se pudo completar la operación.'], 500);
        }
    }
}
