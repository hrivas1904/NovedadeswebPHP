<?php

namespace App\Http\Controllers\Administracion;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\PedidoCompra;
use App\Services\Compras\NotificacionPedidoCompraService;

class ComprasController extends Controller
{
    public function pedidosComprasView()
    {
        return view('administracion.compras.pedidosCompras');
    }

    public function panelAdminView()
    {
        return view('administracion.compras.panelAdmin');
    }

    public function productosProveedoresView()
    {
        return view('administracion.compras.productosProveedores');
    }

    public function productosView()
    {
        return view('administracion.compras.productos');
    }

    public function proveedoresView()
    {
        return view('administracion.compras.proveedores');
    }

    public function listarCentrosCosto()
    {
        $centros = DB::select("CALL SP_LISTAR_CENTRO_COSTOS()");

        return response()->json($centros);
    }

    public function listarProveedores()
    {
        $proveedores = DB::select("CALL SP_LISTAR_PROVEEDORES()");

        return response()->json($proveedores);
    }

    public function listarProductos()
    {
        $productos = DB::select("CALL SP_LISTAR_PRODUCTOS()");

        return response()->json($productos);
    }

    public function guardarPedido(Request $request)
    {
        $request->validate([
            'fecha'                      => ['required', 'date'],
            'prioridad'                  => ['required'],
            'centro_costo_id'            => ['nullable', 'integer', 'exists:centros_costo,id'],
            'proveedor_id'               => ['nullable', 'integer', 'exists:proveedores,id'],
            'descripcion'                => ['nullable', 'string'],

            'detalle'                    => ['required', 'array', 'min:1'],
            'detalle.*.producto_id'      => ['required', 'integer', 'exists:productos,id'],
            'detalle.*.cantidad'         => ['required', 'numeric', 'min:0.01'],
            'detalle.*.precio'           => ['nullable', 'numeric', 'min:0'],
            'detalle.*.descripcion_item' => ['nullable', 'string'],

            'adjuntos'                   => ['nullable', 'array'],
            'adjuntos.*'                 => ['file', 'max:3072', 'mimes:pdf,jpg,jpeg,png,webp,xlsx,xls,doc,docx'],

            'moneda'                     => ['required', 'in:ARS,USD,EUR'],
            'cotizacion_usd'             => ['required_if:moneda,USD', 'nullable', 'numeric', 'gt:0'],
            'fecha_cotizacion'           => ['required_if:moneda,USD', 'nullable', 'date'],
        ]);

        DB::beginTransaction();

        $archivosGuardados = [];

        try {

            // COTIZACIÓN ÚNICAMENTE PARA PEDIDOS USD
            $cotizacion = $request->moneda === 'USD'
                ? $request->cotizacion_usd
                : null;

            $fechaCotizacion = $request->moneda === 'USD'
                ? $request->fecha_cotizacion
                : null;

            // REGISTRAR CABECERA
            $pedido = DB::select(
                "CALL SP_GUARDAR_PEDIDO_COMPRA(?,?,?,?,?,?,?,?,?,?)",
                [
                    $request->fecha,
                    strtoupper($request->prioridad),
                    Auth::id(),
                    $request->centro_costo_id ?: null,
                    $request->proveedor_id ?: null,
                    $request->moneda,
                    $request->descripcion,
                    $cotizacion,
                    $fechaCotizacion,
                    $request->mercadoLibre,
                ]
            );

            $pedidoId = $pedido[0]->pedido_id;

            // REGISTRAR DETALLE
            foreach ($request->detalle as $item) {

                DB::statement(
                    "CALL SP_GUARDAR_DETALLE_PEDIDO_COMPRA(?,?,?,?,?)",
                    [
                        $pedidoId,
                        $item['producto_id'],
                        $item['cantidad'],
                        $item['precio'] ?? null,
                        $item['descripcion_item'] ?? null
                    ]
                );
            }

            // REGISTRAR ADJUNTOS
            if ($request->hasFile('adjuntos')) {

                foreach ($request->file('adjuntos') as $archivo) {

                    $path = $archivo->store(
                        'pedidos_compras/' . $pedidoId,
                        'public'
                    );

                    if ($path === false) {
                        throw new \RuntimeException(
                            'No se pudo almacenar el archivo adjunto.'
                        );
                    }

                    $archivosGuardados[] = $path;

                    DB::statement(
                        "CALL SP_GUARDAR_ADJUNTO_PEDIDO_COMPRA(?,?,?,?)",
                        [
                            $pedidoId,
                            $path,
                            $archivo->getClientOriginalName(),
                            'PRESUPUESTO'
                        ]
                    );
                }
            }

            // EVALUAR AUTODERIVACIÓN / AUTOAUTORIZACIÓN
            DB::statement(
                "CALL SP_AUTODERIVACION_AUTOAUTORIZACION_PCOMPRA(?,?)",
                [
                    $pedidoId,
                    Auth::id()
                ]
            );

            // CONFIRMAR TRANSACCIÓN
            DB::commit();
        } catch (\Throwable $e) {

            DB::rollBack();

            // LIMPIAR ARCHIVOS ALMACENADOS SI FALLA LA OPERACIÓN
            foreach ($archivosGuardados as $path) {

                \Illuminate\Support\Facades\Storage::disk('public')
                    ->delete($path);
            }

            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }

        // ENVIAR NOTIFICACIONES POR CORREO ELECTRÓNICO
        try {

            NotificacionPedidoCompraService::pedidoRegistrado(
                (int) $pedidoId
            );
        } catch (\Throwable $e) {

            \Illuminate\Support\Facades\Log::error(
                'Error al notificar el registro de un pedido de compra',
                [
                    'pedido_id' => $pedidoId,
                    'usuario_id' => Auth::id(),
                    'error' => $e->getMessage()
                ]
            );
        }

        // RESPUESTA EXITOSA
        return response()->json([
            'success' => true,
            'pedido_id' => $pedidoId
        ]);
    }

    public function actualizarPedido(Request $request, $id)
    {
        $validated = $request->validate([
            'prioridad'                  => ['required', 'in:BAJA,MEDIA,URGENTE'],
            'centro_costo_id'            => ['nullable', 'integer', 'exists:centros_costo,id'],
            'proveedor_id'               => ['nullable', 'integer', 'exists:proveedores,id'],
            'moneda'                     => ['nullable', 'in:ARS,USD,EUR'],
            'descripcion'                => ['nullable', 'string'],

            'detalle'                    => ['required', 'array', 'min:1'],
            'detalle.*.id'               => ['nullable', 'integer'],
            'detalle.*.producto_id'      => ['required', 'integer', 'exists:productos,id'],
            'detalle.*.cantidad'         => ['required', 'numeric', 'min:0.01'],
            'detalle.*.precio'           => ['nullable', 'numeric', 'min:0'],
            'detalle.*.descripcion_item' => ['nullable', 'string'],

            'eliminados'                 => ['nullable', 'array'],
            'eliminados.*'               => ['integer', 'distinct'],
        ]);

        DB::beginTransaction();

        try {

            // 1. ACTUALIZAR CABECERA
            DB::statement(
                "CALL SP_ACTUALIZAR_PEDIDO_COMPRA(?,?,?,?,?,?,?)",
                [
                    $id,
                    strtoupper($validated['prioridad']),
                    $validated['centro_costo_id'] ?? null,
                    $validated['proveedor_id'] ?? null,
                    $validated['moneda'] ?? null,
                    $validated['descripcion'] ?? null,
                    Auth::id(),
                ]
            );

            // 2. ELIMINAR PRODUCTOS QUITADOS
            $eliminados = $validated['eliminados'] ?? [];

            if (!empty($eliminados)) {
                DB::table('detalle_pedidos_compras')
                    ->where('pedido_compra_id', $id)
                    ->whereIn('id', $eliminados)
                    ->delete();
            }

            // 3. ACTUALIZAR O INSERTAR DETALLES
            foreach ($validated['detalle'] as $item) {

                $precio = $item['precio'] ?? null;

                if (!empty($item['id'])) {

                    // Actualizar línea existente
                    DB::statement(
                        "CALL SP_ACTUALIZAR_DETALLE_PEDIDO_COMPRA(?,?,?,?,?)",
                        [
                            $item['id'],
                            $item['producto_id'],
                            $item['cantidad'],
                            $precio,
                            $item['descripcion_item'] ?? null,
                        ]
                    );
                } else {

                    // Registrar nueva línea
                    DB::statement(
                        "CALL SP_GUARDAR_DETALLE_PEDIDO_COMPRA(?,?,?,?,?)",
                        [
                            $id,
                            $item['producto_id'],
                            $item['cantidad'],
                            $precio,
                            $item['descripcion_item'] ?? null,
                        ]
                    );
                }
            }

            // 4. EVALUAR AUTODERIVACIÓN / AUTOAUTORIZACIÓN
            DB::statement(
                "CALL SP_AUTODERIVACION_AUTOAUTORIZACION_PCOMPRA(?,?)",
                [
                    $id,
                    Auth::id()
                ]
            );

            // 5. CONFIRMAR TRANSACCIÓN
            DB::commit();

            return response()->json([
                'success' => true,
                'mensaje' => 'Pedido actualizado correctamente.',
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage(),
            ], 500);
        }
    }

    public function listarPedidosCompras(Request $request)
    {
        Log::info('COMPRAS - LISTAR - INICIO', [
            'usuario' => Auth::id(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $data = DB::select(
            "CALL SP_LISTAR_PEDIDOS_COMPRAS(?,?,?,?,?,?,?,?)",
            [
                Auth::id(),
                $request->prioridades ?: null,
                $request->estados ?: null,
                $request->autorizaciones ?: null,
                $request->desde ?: null,
                $request->hasta ?: null,
                $request->tieneFactura ?: null,
                Gate::allows('compras-ver-todos') ? 1 : 0,
            ]
        );

        return response()->json([
            'data' => $data
        ]);
    }



    public function exportarExcel(Request $request)
    {
        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();

        $cabecera = [

            'NUMERO',
            'FECHA',
            'PROVEEDOR',
            'COMPROBANTE',
            'CONDICIONPAGO',
            'SUCURSAL',
            'DESCRIPCION',
            'PRODUCTO',
            'DESCRIPCIONITEM',
            'FECHAPROXPASO',
            'CANTIDAD',
            'PRECIO',
            'WORKFLOW',
            'PROVINCIA_ORIGEN_TRANSACCION',
            'PROVINCIA_DESTINO_TRANSACCION',
            'PROVINCIA_ORIGEN_PRODUCTO',
            'PROVINCIA_DESTINO_PRODUCTO',
            'DIMENSION',
            'DIMENSIONVALOR',
            'DIMENSION2',
            'DIMENSIONVALOR2',
            'EQUIPO_SOLICITANTE'

        ];

        $sheet->fromArray($cabecera);

        $fila = 2;

        foreach ($request->ids as $pedidoId) {

            $detalle = DB::select(
                "CALL SP_EXPORTAR_PEDIDOS_COMPRAS(?)",
                [$pedidoId]
            );

            foreach ($detalle as $item) {

                $sheet->setCellValue('A' . $fila, $item->NUMERO);
                $sheet->setCellValue('B' . $fila, $item->FECHA);
                $sheet->setCellValue('C' . $fila, $item->PROVEEDOR);
                $sheet->setCellValue('D' . $fila, $item->COMPROBANTE);
                $sheet->setCellValue('E' . $fila, $item->CONDICIONPAGO);
                $sheet->setCellValue('F' . $fila, $item->SUCURSAL);
                $sheet->setCellValue('G' . $fila, $item->DESCRIPCION);
                $sheet->setCellValue('H' . $fila, $item->PRODUCTO);
                $sheet->setCellValue('I' . $fila, $item->DESCRIPCIONITEM);
                $sheet->setCellValue('J' . $fila, $item->FECHAPROXPASO);
                $sheet->setCellValue('K' . $fila, $item->CANTIDAD);
                $sheet->setCellValue('L' . $fila, $item->PRECIO);
                $sheet->setCellValue('M' . $fila, $item->WORKFLOW);
                $sheet->setCellValue('N' . $fila, $item->PROVINCIA_ORIGEN_TRANSACCION);
                $sheet->setCellValue('O' . $fila, $item->PROVINCIA_DESTINO_TRANSACCION);
                $sheet->setCellValue('P' . $fila, $item->PROVINCIA_ORIGEN_PRODUCTO);
                $sheet->setCellValue('Q' . $fila, $item->PROVINCIA_DESTINO_PRODUCTO);
                $sheet->setCellValue('R' . $fila, $item->DIMENSION);
                $sheet->setCellValue('S' . $fila, $item->DIMENSIONVALOR);
                $sheet->setCellValue('T' . $fila, $item->DIMENSION2);
                $sheet->setCellValue('U' . $fila, $item->DIMENSIONVALOR2);
                $sheet->setCellValue('V' . $fila, $item->EQUIPO_SOLICITANTE);

                $fila++;
            }

            DB::statement("CALL SP_FINALIZAR_PEDIDO(?)", [$pedidoId]);
        }

        foreach (range('A', 'V') as $col) {

            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        $nombre = 'PedidosCompras_' . date('YmdHis') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {

            $writer->save('php://output');
        }, $nombre);
    }

    public function aprobarPedido(Request $request)
    {
        DB::transaction(function () use ($request) {

            DB::statement(
                "CALL SP_APROBAR_PEDIDO_COMPRA(?, ?, ?)",
                [
                    Auth::id(),
                    $request->id,
                    $request->requiereGerente
                ]
            );
        });

        NotificacionPedidoCompraService::pedidoAprobado(
            (int) $request->id
        );

        return response()->json([
            "success" => true
        ]);
    }

    public function rechazarPedido(Request $request)
    {
        $request->validate([
            'id' => ['required', 'integer'],
            'motivoRechazo' => [
                'nullable',
                'string',
                'max:1000'
            ],
        ]);

        DB::transaction(function () use ($request) {

            DB::statement(
                "CALL SP_RECHAZAR_PEDIDO_COMPRA(?,?,?)",
                [
                    Auth::id(),
                    $request->id,
                    $request->motivoRechazo ?: null
                ]
            );
        });

        NotificacionPedidoCompraService::pedidoRechazado(
            (int) $request->id
        );

        return response()->json([
            "success" => true
        ]);
    }

    public function eliminarPedido(Request $request)
    {
        $request->validate([
            'id' => ['required', 'integer'],
            'motivoEliminacion' => ['required', 'string', 'max:1000'],
        ]);

        $pedido = DB::table('pedidos_compras')
            ->select('id', 'solicitante_id', 'autorizacion', 'deleted_at')
            ->where('id', $request->id)
            ->first();

        if (!$pedido || $pedido->deleted_at) {
            return response()->json([
                'success' => false,
                'mensaje' => 'El pedido no existe o ya fue eliminado.'
            ], 404);
        }

        if (!in_array($pedido->autorizacion, ['PENDIENTE', 'REQUIERE AUTORIZACIÓN GERENTE'], true)) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Solo se pueden eliminar pedidos que todavía no fueron autorizados.'
            ], 422);
        }

        // Administradores y jefas eliminan cualquiera; el resto, solo los propios
        $esPropio = (int) $pedido->solicitante_id === (int) Auth::id();

        if (!$esPropio && Gate::denies('compras-eliminar-pedidos')) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Solo podés eliminar tus propios pedidos.'
            ], 403);
        }

        DB::statement(
            "CALL SP_ELIMINAR_PEDIDO_COMPRA(?,?,?)",
            [
                Auth::id(),
                $request->id,
                trim($request->motivoEliminacion)
            ]
        );

        return response()->json([
            'success' => true,
            'mensaje' => 'Pedido eliminado correctamente.'
        ]);
    }

    public function verDetallePedido($id)
    {
        $cabecera = DB::select(
            "CALL SP_VER_CABECERA_PEDIDO_COMPRA(?)",
            [$id]
        );

        $detalle = DB::select(
            "CALL SP_VER_DETALLE_PEDIDO_COMPRA(?)",
            [$id]
        );

        return response()->json([
            'cabecera' => $cabecera[0],
            'detalle' => $detalle
        ]);
    }

    public function listarAdjuntos($id, $tipo = 'PRESUPUESTO')
    {
        $adjuntos = DB::select("CALL SP_LISTAR_ADJUNTOS_PEDIDO_COMPRA(?,?)", [$id, $tipo]);

        $adjuntos = collect($adjuntos)->map(function ($a) {
            return [
                'id'       => $a->id,
                'nombre'   => $a->nombre_original,
                'url'      => Storage::disk('public')->url($a->archivo),
                'esImagen' => preg_match('/\.(jpg|jpeg|png|webp)$/i', $a->archivo) === 1,
            ];
        });

        return response()->json(['data' => $adjuntos]);
    }

    public function subirOrdenCompra(Request $request, $id)
    {
        if (Gate::denies('compras-orden')) {
            return response()->json(['success' => false, 'mensaje' => 'No tenés permisos para esta acción.'], 403);
        }

        $pedido = DB::table('pedidos_compras')->where('id', $id)->first();

        if (!$pedido) {
            return response()->json(['success' => false, 'mensaje' => 'Pedido no encontrado.'], 404);
        }

        if ($pedido->autorizacion !== 'APROBADA') {
            return response()->json(['success' => false, 'mensaje' => 'Solo se puede cargar la orden de compra en pedidos ya autorizados.'], 422);
        }

        $request->validate([
            'archivo' => ['required', 'file', 'max:3072', 'mimes:pdf,jpg,jpeg,png,webp,xlsx,xls,doc,docx'],
        ]);

        $archivo = $request->file('archivo');
        $path = $archivo->store('pedidos_compras/' . $id, 'public');

        DB::statement(
            "CALL SP_GUARDAR_ADJUNTO_PEDIDO_COMPRA(?,?,?,?)",
            [$id, $path, $archivo->getClientOriginalName(), 'ORDEN_COMPRA']
        );

        return response()->json(['success' => true]);
    }

    public function crearProducto(Request $request)
    {
        $request->validate([
            'nombreProducto' => ['required', 'string', 'max:255'],
            'codigoProducto' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::statement(
                "CALL SP_NUEVO_PRODUCTO(?,?)",
                [$request->nombreProducto, $request->codigoProducto]
            );

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function editarProducto(Request $request)
    {
        $request->validate([
            'idProducto'      => ['required', 'integer', 'exists:productos,id'],
            'nombreProducto'  => ['required', 'string', 'max:255'],
            'codigoProducto'  => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::statement(
                "CALL SP_EDITAR_PRODUCTO(?,?,?,?)",
                [$request->idProducto, $request->nombreProducto, $request->codigoProducto, Auth::user()->id]
            );

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function crearProveedor(Request $request)
    {
        $request->validate([
            'nombreProveedor' => ['required', 'string', 'max:255'],
            'razonSocial'     => ['nullable', 'string', 'max:255'],
            'cuitProveedor'   => ['nullable', 'string', 'max:20'],
            'codigoProveedor' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::statement(
                "CALL SP_NUEVO_PROVEEDOR(?,?,?,?)",
                [
                    $request->nombreProveedor,
                    $request->razonSocial,
                    $request->cuitProveedor,
                    $request->codigoProveedor,
                ]
            );

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function editarProveedor(Request $request)
    {
        $request->validate([
            'idProveedor'      => ['required', 'integer', 'exists:proveedores,id'],
            'nombreProveedor'  => ['required', 'string', 'max:255'],
            'razonSocial'      => ['nullable', 'string', 'max:255'],
            'cuitProveedor'    => ['nullable', 'string', 'max:20'],
            'codigoProveedor'  => ['nullable', 'string', 'max:255'],
        ]);

        try {
            DB::statement(
                "CALL SP_EDITAR_PROVEEDOR(?,?,?,?,?,?)",
                [
                    $request->idProveedor,
                    $request->nombreProveedor,
                    $request->razonSocial,
                    $request->cuitProveedor,
                    $request->codigoProveedor,
                    Auth::user()->id
                ]
            );

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function aprobarPedidoGerente(Request $request)
    {
        DB::transaction(function () use ($request) {

            DB::statement(
                "CALL SP_APROBACION_GERENTE_PEDIDO_COMPRA(?,?)",
                [
                    Auth::id(),
                    $request->id
                ]
            );
        });

        NotificacionPedidoCompraService::pedidoAprobadoGerente(
            (int) $request->id
        );

        return response()->json([
            'success' => true
        ]);
    }

    public function listarObservaciones($pedidoId)
    {
        $observaciones = DB::select('CALL sp_pedido_observaciones_listar(?)', [$pedidoId]);
        return response()->json($observaciones);
    }

    public function crearObservacion(Request $request, $pedidoId)
    {
        $request->validate([
            'mensaje' => 'required|string|max:2000',
        ]);

        $result = DB::select('CALL sp_pedido_observaciones_crear(?, ?, ?)', [
            $pedidoId,
            Auth::id(),
            $request->input('mensaje'),
        ]);

        return response()->json([
            'id' => $result[0]->id,
            'usuario_nombre' => Auth::user()->name,
            'mensaje' => $request->input('mensaje'),
            'created_at' => now()->toDateTimeString(),
        ]);
    }

    public function subirPresupuesto(Request $request, $id)
    {
        $request->validate([
            'archivo' => [
                'required',
                'file',
                'max:3072',
                'mimes:pdf,jpg,jpeg,png,webp,xlsx,xls,doc,docx'
            ],
        ]);

        $pedido = DB::table('pedidos_compras')
            ->where('id', $id)
            ->first();

        if (!$pedido) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Pedido no encontrado.'
            ], 404);
        }

        try {

            $archivo = $request->file('archivo');

            $path = $archivo->store(
                'pedidos_compras/' . $id,
                'public'
            );

            DB::statement(
                "CALL SP_GUARDAR_ADJUNTO_PEDIDO_COMPRA(?,?,?,?)",
                [
                    $id,
                    $path,
                    $archivo->getClientOriginalName(),
                    'PRESUPUESTO'
                ]
            );

            return response()->json([
                'success' => true,
                'mensaje' => 'Presupuesto cargado correctamente.'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function eliminarPresupuesto($id)
    {
        $adjunto = DB::table('pedidos_compras_adjuntos')
            ->where('id', $id)
            ->where('tipo', 'PRESUPUESTO')
            ->first();

        if (!$adjunto) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Presupuesto no encontrado.'
            ], 404);
        }

        DB::beginTransaction();

        try {

            if (
                $adjunto->archivo &&
                Storage::disk('public')->exists($adjunto->archivo)
            ) {
                Storage::disk('public')->delete($adjunto->archivo);
            }

            DB::statement(
                "CALL SP_ELIMINAR_ADJUNTO_PEDIDO_COMPRA(?)",
                [$id]
            );

            DB::commit();

            return response()->json([
                'success' => true,
                'mensaje' => 'Presupuesto eliminado correctamente.'
            ]);
        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function eliminarOrdenCompra($id)
    {
        try {

            $adjunto = DB::table('pedidos_compras_adjuntos')
                ->where('id', $id)
                ->where('tipo', 'ORDEN_COMPRA')
                ->first();

            if (!$adjunto) {
                return response()->json([
                    'success' => false,
                    'mensaje' => 'La orden de compra no existe.'
                ], 404);
            }

            // Eliminar archivo físico
            if ($adjunto->archivo && Storage::disk('public')->exists($adjunto->archivo)) {
                Storage::disk('public')->delete($adjunto->archivo);
            }

            // Eliminar registro
            DB::statement(
                'CALL SP_ELIMINAR_ADJUNTO_PEDIDO_COMPRA(?)',
                [$id]
            );

            return response()->json([
                'success' => true,
                'mensaje' => 'Orden de compra eliminada correctamente.'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'No fue posible eliminar la orden de compra.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function subirFactura(Request $request, $id)
    {
        if (Gate::denies('compras-facturas')) {
            return response()->json([
                'success' => false,
                'mensaje' => 'No tenés permisos para esta acción.'
            ], 403);
        }

        $pedido = DB::table('pedidos_compras')
            ->where('id', $id)
            ->first();

        if (!$pedido) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Pedido no encontrado.'
            ], 404);
        }

        if ($pedido->autorizacion !== 'APROBADA') {
            return response()->json([
                'success' => false,
                'mensaje' => 'Solo se pueden cargar facturas en pedidos ya autorizados.'
            ], 422);
        }

        $request->validate([
            'archivo' => [
                'required',
                'file',
                'max:3072',
                'mimes:pdf,jpg,jpeg,png,webp,xlsx,xls,doc,docx'
            ],
        ]);

        $archivo = $request->file('archivo');

        $path = $archivo->store(
            'pedidos_compras/' . $id,
            'public'
        );

        DB::statement(
            "CALL SP_GUARDAR_ADJUNTO_PEDIDO_COMPRA(?,?,?,?)",
            [
                $id,
                $path,
                $archivo->getClientOriginalName(),
                'FACTURA'
            ]
        );

        return response()->json([
            'success' => true,
            'mensaje' => 'Factura adjuntada correctamente.'
        ]);
    }

    public function listarFacturas($id)
    {
        $facturas = DB::table('pedidos_compras_adjuntos')
            ->where('pedido_compra_id', $id)
            ->where('tipo', 'FACTURA')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($facturas);
    }

    public function eliminarFactura($id)
    {
        if (Gate::denies('compras-facturas')) {
            return response()->json([
                'success' => false,
                'mensaje' => 'No tenés permisos para esta acción.'
            ], 403);
        }

        $factura = DB::table('pedidos_compras_adjuntos')
            ->where('id', $id)
            ->where('tipo', 'FACTURA')
            ->first();

        if (!$factura) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Factura no encontrada.'
            ], 404);
        }

        try {

            if (
                $factura->archivo &&
                Storage::disk('public')->exists($factura->archivo)
            ) {
                Storage::disk('public')->delete($factura->archivo);
            }

            DB::table('pedidos_compras_adjuntos')
                ->where('id', $id)
                ->where('tipo', 'FACTURA')
                ->delete();

            return response()->json([
                'success' => true,
                'mensaje' => 'Factura eliminada correctamente.'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'No se pudo eliminar la factura.'
            ], 500);
        }
    }

    public function descargarFactura($id)
    {
        // Buscar la última factura asociada al pedido
        $factura = DB::table('pedidos_compras_adjuntos')
            ->where('pedido_compra_id', $id)
            ->where('tipo', 'FACTURA')
            ->orderByDesc('id')
            ->first();

        if (!$factura) {
            abort(404, 'No se encontró ninguna factura para este pedido.');
        }

        // Verificar que el archivo exista
        if (!Storage::disk('public')->exists($factura->archivo)) {
            abort(404, 'El archivo de la factura no existe.');
        }

        // Preparar la descarga
        $descarga = Storage::disk('public')->download(
            $factura->archivo,
            $factura->nombre_original
        );

        // Marcar la factura como descargada
        DB::table('pedidos_compras_adjuntos')
            ->where('id', $factura->id)
            ->where('tipo', 'FACTURA')
            ->update([
                'descargada' => 1
            ]);

        return $descarga;
    }

    public function subirRemito(Request $request, $id)
    {
        $pedido = DB::table('pedidos_compras')
            ->where('id', $id)
            ->first();

        if (!$pedido) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Pedido no encontrado.'
            ], 404);
        }

        $request->validate([
            'archivo' => [
                'required',
                'file',
                'max:3072',
                'mimes:pdf,jpg,jpeg,png,webp,xlsx,xls,doc,docx'
            ],
        ]);

        $archivo = $request->file('archivo');

        $path = $archivo->store(
            'pedidos_compras/' . $id,
            'public'
        );

        DB::statement(
            "CALL SP_GUARDAR_ADJUNTO_PEDIDO_COMPRA(?,?,?,?)",
            [
                $id,
                $path,
                $archivo->getClientOriginalName(),
                'REMITO'
            ]
        );

        return response()->json([
            'success' => true,
            'mensaje' => 'Remito adjuntado correctamente.'
        ]);
    }

    public function listarRemitos($id)
    {
        $remitos = DB::table('pedidos_compras_adjuntos')
            ->where('pedido_compra_id', $id)
            ->where('tipo', 'REMITO')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($remitos);
    }

    public function eliminarRemito($id)
    {
        $remito = DB::table('pedidos_compras_adjuntos')
            ->where('id', $id)
            ->where('tipo', 'REMITO')
            ->first();

        if (!$remito) {
            return response()->json([
                'success' => false,
                'mensaje' => 'Remito no encontrado.'
            ], 404);
        }

        try {

            if (
                $remito->archivo &&
                Storage::disk('public')->exists($remito->archivo)
            ) {
                Storage::disk('public')->delete($remito->archivo);
            }

            DB::table('pedidos_compras_adjuntos')
                ->where('id', $id)
                ->where('tipo', 'REMITO')
                ->delete();

            return response()->json([
                'success' => true,
                'mensaje' => 'Remito eliminado correctamente.'
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'mensaje' => 'No se pudo eliminar el remito.'
            ], 500);
        }
    }

    public function obtenerValorDolarOficial()
    {
        try {
            $ch = curl_init("https://dolarapi.com/v1/dolares/oficial");
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $jsonResponse = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($jsonResponse, true);
            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'mensaje' => 'No se pudo obtener el valor dolar'
            ], 500);
        };
    }
}
