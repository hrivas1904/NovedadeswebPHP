<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Administracion\ComprasController;
use App\Http\Controllers\Administracion\AnalisisController;
use App\Http\Controllers\Administracion\DashboardController;
use App\Http\Controllers\Administracion\ImportacionController;
use App\Http\Controllers\Administracion\InterbankingController;
use App\Http\Controllers\Administracion\MovimientosController;
use App\Http\Controllers\Administracion\PresupuestarController;
use App\Http\Controllers\Administracion\SaldosCuentaController;
use App\Http\Controllers\Administracion\ConciliacionesController;
use App\Http\Controllers\Administracion\CopagosController;
use App\Http\Controllers\Administracion\LinksController;

Route::middleware(['auth'])->group(function () {
    Route::middleware('can:compras')->group(function () {
        //DOLARAPI.COM
        Route::get('/obtenerValorDolarOficial', [ComprasController::class, 'obtenerValorDolarOficial']);

        //COMPRAS
        Route::get('/pedidosComprasView', [ComprasController::class, 'pedidosComprasView'])->name('pedidosComprasView');
        Route::get('/panelAdminView', [ComprasController::class, 'panelAdminView'])->name('panelAdminView');
        Route::get('/productosProveedoresView', [ComprasController::class, 'productosProveedoresView'])->name('productosProveedoresView')->middleware('can:compras-catalogo');
        Route::get('/productosView', [ComprasController::class, 'productosView'])->name('productosView')->middleware('can:compras-catalogo');
        Route::get('/proveedoresView', [ComprasController::class, 'proveedoresView'])->name('proveedoresView')->middleware('can:compras-catalogo');
        Route::get('/compras/centros-costo/listar', [ComprasController::class, 'listarCentrosCosto'])->name('compras.listarCentrosCosto');
        Route::get('/compras/proveedores/listar', [ComprasController::class, 'listarProveedores'])->name('compras.listarProveedores');
        Route::get('/compras/productos/listar', [ComprasController::class, 'listarProductos'])->name('compras.listarProductos');
        Route::post('/compras/guardar', [ComprasController::class, 'guardarPedido'])->name('compras.guardar')->middleware('can:compras-operar');
        Route::get('/compras/listar', [ComprasController::class, 'listarPedidosCompras'])->name('compras.listar');
        Route::post('/compras/exportar-excel', [ComprasController::class, 'exportarExcel'])->name('compras.exportarExcel')->middleware('can:compras-exportar');
        Route::post('/compras/aprobar', [ComprasController::class, 'aprobarPedido'])->middleware('can:compras-autorizar');
        Route::post('/compras/rechazar', [ComprasController::class, 'rechazarPedido'])->middleware('can:compras-autorizar');
        Route::post('/compras/eliminar', [ComprasController::class, 'eliminarPedido'])->middleware('can:compras-operar');
        Route::get('/compras/ver/{id}', [ComprasController::class, 'verDetallePedido']);
        Route::get('/compras/{id}/adjuntos/{tipo?}', [ComprasController::class, 'listarAdjuntos'])->name('compras.adjuntos.listar');
        Route::post('/compras/{id}/orden-compra', [ComprasController::class, 'subirOrdenCompra'])->name('compras.ordenCompra.subir')->middleware('can:compras-orden');
        Route::post('/compras/productos/crear', [ComprasController::class, 'crearProducto'])->name('compras.crearProducto')->middleware('can:compras-catalogo');
        Route::post('/compras/productos/editar', [ComprasController::class, 'editarProducto'])->name('compras.editarProducto')->middleware('can:compras-catalogo');
        Route::post('/compras/proveedores/crear', [ComprasController::class, 'crearProveedor'])->name('compras.crearProveedor')->middleware('can:compras-catalogo');
        Route::post('/compras/proveedores/editar', [ComprasController::class, 'editarProveedor'])->name('compras.editarProveedor')->middleware('can:compras-catalogo');
        Route::post('/compras/aprobar-gerente', [ComprasController::class, 'aprobarPedidoGerente'])->middleware('can:compras-gerencia');
        Route::get('pedidos/{pedido}/listarObservaciones', [ComprasController::class, 'listarObservaciones'])->name('pedidos.observaciones.index');
        Route::post('pedidos/{pedido}/agregarObservaciones', [ComprasController::class, 'crearObservacion'])->name('pedidos.observaciones.store')->middleware('can:compras-operar');
        Route::post('/compras/pedidos/{id}/presupuestos', [ComprasController::class, 'subirPresupuesto'])->middleware('can:compras-operar');
        Route::delete('/compras/presupuestos/{id}', [ComprasController::class, 'eliminarPresupuesto'])->middleware('can:compras-eliminar');
        Route::put('/compras/pedidos/{id}/actualizar', [ComprasController::class, 'actualizarPedido'])->middleware('can:compras-operar');
        Route::delete('/compras/orden-compra/{id}', [ComprasController::class, 'eliminarOrdenCompra'])->name('compras.eliminarOrdenCompra')->middleware('can:compras-eliminar');
        Route::get('/compras/{id}/facturas', [ComprasController::class, 'listarFacturas']);
        Route::post('/compras/{id}/factura', [ComprasController::class, 'subirFactura'])->middleware('can:compras-facturas');
        Route::delete('/compras/facturas/{id}', [ComprasController::class, 'eliminarFactura'])->middleware('can:compras-facturas');
        Route::get('/compras/factura/{id}/descargar', [ComprasController::class, 'descargarFactura'])->name('compras.factura.descargar');
        Route::post('/compras/{id}/remito', [ComprasController::class, 'subirRemito'])->middleware('can:compras-operar');
        Route::get('/compras/{id}/remitos', [ComprasController::class, 'listarRemitos']);
        Route::delete('/compras/remitos/{id}', [ComprasController::class, 'eliminarRemito'])->middleware('can:compras-eliminar');
    });

    Route::middleware('can:finanzas')->group(function () {
        //DASHBOARD
        Route::get('/homeView', [DashboardController::class, 'homeView'])->name('homeViewFinance');
        Route::get('/operacionDiaView', [DashboardController::class, 'operacionDiaView'])->name('operacionDiaView');

        Route::get('/posicion/data', [DashboardController::class, 'data'])->name('posicion.data');
        Route::get('/hoy/data', [DashboardController::class, 'dataHoy'])->name('hoy.dataHoy');

        //PRESUPUESTAR
        Route::get('/presupuestarView', [PresupuestarController::class, 'presupuestarView'])->name('presupuestarView');

        Route::get('/presupuestar', [PresupuestarController::class, 'index'])->name('presupuestar.index');
        Route::post('/presupuestar/geclisa/preview', [PresupuestarController::class, 'previewGeclisa'])->name('presupuestar.geclisa.preview');
        Route::post('/presupuestar/geclisa/confirmar', [PresupuestarController::class, 'confirmarGeclisa'])->name('presupuestar.geclisa.confirmar');
        Route::post('/presupuestar/finnegans/preview', [PresupuestarController::class, 'previewFinnegans'])->name('presupuestar.finnegans.preview');
        Route::post('/presupuestar/finnegans/confirmar', [PresupuestarController::class, 'confirmarFinnegans'])->name('presupuestar.finnegans.confirmar');
        Route::get('/presupuestar/recurrentes', [PresupuestarController::class, 'listarRecurrentes'])->name('presupuestar.recurrentes.listar');
        Route::post('/presupuestar/recurrentes', [PresupuestarController::class, 'guardarRecurrente'])->name('presupuestar.recurrentes.guardar');
        Route::delete('/presupuestar/recurrentes/{id}', [PresupuestarController::class, 'eliminarRecurrente'])->name('presupuestar.recurrentes.eliminar');
        Route::post('/presupuestar/recurrentes/aplicar', [PresupuestarController::class, 'aplicarRecurrentes'])->name('presupuestar.recurrentes.aplicar');

        //INTERBANKING
        Route::get('/interbankingView', [InterbankingController::class, 'interbankingView'])->name('interbankingView');
        Route::post('/interbanking/preview', [InterbankingController::class, 'preview'])->name('interbanking.preview');
        Route::post('/interbanking/confirmar', [InterbankingController::class, 'confirmar'])->name('interbanking.confirmar');

        //ANALISIS
        Route::get('/homeAnalisisView', [AnalisisController::class, 'homeAnalisisView'])->name('homeAnalisisView');
        Route::get('/flujoFondosView', [AnalisisController::class, 'flujoFondosView'])->name('flujoFondosView');
        Route::get('/comparativaView', [AnalisisController::class, 'comparativaView'])->name('comparativaView');
        Route::get('/comparativoSeis/detalle', [AnalisisController::class, 'comparativoSeisDetalle'])->name('comparativoSeis.detalle');
        Route::get('/presupuestadoView', [AnalisisController::class, 'presupuestadoView'])->name('presupuestadoView');
        Route::get('/resumenAnualView', [AnalisisController::class, 'resumenAnualView'])->name('resumenAnualView');
        Route::get('/comparativaPresupuestoView', [AnalisisController::class, 'comparativaPresupuestoView'])->name('comparativaPresupuestoView');
        Route::get('/analisis/comparativo-diario', [AnalisisController::class, 'comparativaDiarioView'])->name('comparativaDiarioView');
        Route::get('/analisis/comparativo-diario/detalle', [AnalisisController::class, 'comparativoDiarioDetalle'])->name('comparativoDiario.detalle');
        Route::get('/analisis/flujo-fondos/detalle', [AnalisisController::class, 'detalleConceptoFlujoFondos'])->name('flujoFondos.detalle');

        //IMPORTACION
        Route::get('/importacionView', [ImportacionController::class, 'importacionView'])->name('importacionView');
        Route::get('/importMovBancariosView', [ImportacionController::class, 'importMovBancariosView'])->name('importMovBancariosView');
        Route::get('/importMovCajaView', [ImportacionController::class, 'importMovCajaView'])->name('importMovCajaView');
        Route::get('/importTsvView', [ImportacionController::class, 'importTsvView'])->name('importTsvView');
        Route::post('/importacion/caja/preview', [ImportacionController::class, 'previewCaja'])->name('importacion.caja.preview');
        Route::post('/importacion/caja/confirmar', [ImportacionController::class, 'confirmarCaja'])->name('importacion.caja.confirmar');
        Route::post('/importacion/tsv/preview', [ImportacionController::class, 'previewTsv'])->name('importacion.tsv.preview');
        Route::post('/importacion/tsv/confirmar', [ImportacionController::class, 'confirmarTsv'])->name('importacion.tsv.confirmar');

        //SALDOS POR CUENTAS
        Route::get('/saldos-cuenta', [SaldosCuentaController::class, 'index'])->name('saldosCuenta.index');
        Route::get('/saldos-cuenta/data', [SaldosCuentaController::class, 'data'])->name('saldosCuenta.data');
        Route::post('/saldos-cuenta/guardar', [SaldosCuentaController::class, 'guardar'])->name('saldosCuenta.guardar');
        Route::post('/saldos-cuenta/eliminar', [SaldosCuentaController::class, 'eliminar'])->name('saldosCuenta.eliminar');
    });

    Route::middleware('can:movimientos')->group(function () {
        //MOVIMIENTOS
        Route::get('/movimientosView', [MovimientosController::class, 'movimientosView'])->name('movimientosView');
        Route::get('/movimientos/data', [MovimientosController::class, 'movimientosData'])->name('movimientosData');
        Route::post('/movimientos/manual', [MovimientosController::class, 'movimientosGuardarManual'])->name('movimientosGuardarManual');

        Route::post('/movimientos/masivo/estado', [MovimientosController::class, 'actualizarEstadoMasivo'])->name('movimientos.estadoMasivo');
        Route::post('/movimientos/masivo/duplicar', [MovimientosController::class, 'duplicarMasivo'])->name('movimientos.duplicarMasivo');
        Route::post('/movimientos/masivo/eliminar', [MovimientosController::class, 'eliminarMasivo'])->name('movimientos.eliminarMasivo');
        Route::post('/movimientos/masivo/fecha', [MovimientosController::class, 'actualizarFechaMasiva'])->name('movimientos.fechaMasiva');

        Route::post('/movimientos/{id}/estado', [MovimientosController::class, 'actualizarEstado'])->name('movimientos.estado');
        Route::post('/movimientos/{id}/fecha', [MovimientosController::class, 'actualizarFecha'])->name('movimientos.fecha');
        Route::post('/movimientos/{id}/duplicar', [MovimientosController::class, 'duplicar'])->name('movimientos.duplicar');
        Route::post('/movimientos/{id}/eliminar', [MovimientosController::class, 'eliminar'])->name('movimientos.eliminar');
        Route::post('/movimientos/{id}/operacion', [MovimientosController::class, 'actualizarOperacion'])->name('movimientos.operacion');

        Route::post('/movimientos/{id}/cuenta', [MovimientosController::class, 'actualizarCuenta'])->name('movimientos.cuenta');
        Route::post('/movimientos/{id}/concepto', [MovimientosController::class, 'actualizarConcepto'])->name('movimientos.concepto');
        Route::post('/movimientos/{id}/texto', [MovimientosController::class, 'actualizarTexto'])->name('movimientos.texto');
        Route::post('/movimientos/{id}/importe', [MovimientosController::class, 'actualizarImporte'])->name('movimientos.importe');

        Route::post('/movimientos/exportar-seleccionados', [MovimientosController::class, 'exportarSeleccionados'])
            ->name('movimientos.exportarSeleccionados');
    });

    Route::middleware('can:conciliaciones')->group(function () {
        //IMPORTACION DE EXTRACTOS (también se usa desde Conciliaciones)
        Route::post('/importacion/bancos/preview', [ImportacionController::class, 'previewBancos'])->name('importacion.bancos.preview');
        Route::post('/importacion/bancos/confirmar', [ImportacionController::class, 'confirmarBancos'])->name('importacion.bancos.confirmar');

        //CONCILIACIONES
        Route::get('/conciliacionesHomeView', [ConciliacionesController::class, 'conciliacionesHomeView'])->name('conciliacionesHomeView');
        Route::get('/conciliacionesMacroView', [ConciliacionesController::class, 'conciliacionesMacroView'])->name('conciliacionesMacroView');
        Route::get('/conciliacionesNacionView', [ConciliacionesController::class, 'conciliacionesNacionView'])->name('conciliacionesNacionView');
        Route::get('/conciliacionesFrances986View', [ConciliacionesController::class, 'conciliacionesFrances986View'])->name('conciliacionesFrances986View');
        Route::get('/conciliacionesFrances1001View', [ConciliacionesController::class, 'conciliacionesFrances1001View'])->name('conciliacionesFrances1001View');

        Route::get('/conciliacion/data', [ConciliacionesController::class, 'data'])->name('conciliacion.data');
        Route::post('/conciliacion/movimiento/{id}/estado', [ConciliacionesController::class, 'actualizarEstado'])->name('conciliacion.estado');
        Route::post('/conciliacion/estado-masivo', [ConciliacionesController::class, 'actualizarEstadoMasivo'])->name('conciliacion.estadoMasivo');
        Route::post('/conciliacion/movimiento/{id}/comprobante', [ConciliacionesController::class, 'actualizarComprobante'])->name('conciliacion.comprobante');
        Route::post('/conciliacion/pagos/preview', [ConciliacionesController::class, 'previewPagos'])->name('conciliacion.pagos.preview');
        Route::post('/conciliacion/pagos/confirmar', [ConciliacionesController::class, 'confirmarPagos'])->name('conciliacion.pagos.confirmar');

        Route::post('/conciliacion/extracto/preview', [ImportacionController::class, 'previewBancos'])->name('conciliacion.extracto.preview');
        Route::post('/conciliacion/extracto/confirmar', [ImportacionController::class, 'confirmarBancos'])->name('conciliacion.extracto.confirmar');

        Route::post('/conciliacion/pagos-honorarios/preview', [ConciliacionesController::class, 'previewPagosHonorarios'])->name('conciliacion.pagosHonorarios.preview');
        Route::post('/conciliacion/pagos-honorarios/confirmar', [ConciliacionesController::class, 'confirmarPagosHonorarios'])->name('conciliacion.pagosHonorarios.confirmar');

        Route::post('/conciliacion/movimiento/{id}/comentario', [ConciliacionesController::class, 'actualizarComentario'])->name('conciliacion.comentario');
    });

    Route::middleware('can:cobranzas')->group(function () {
        //COPAGOS IPS
        Route::get('/copagos/index', [CopagosController::class, 'vistaCopagos'])->name('copagos.index');
        Route::post('/copagos/liquidacion', [CopagosController::class, 'cargarLiquidacion'])->name('cargarLiquidacion');
        Route::get('/copagos/liquidacion', [CopagosController::class, 'listarLiquidacion'])->name('listarLiquidacion');
        Route::post('/copagos/caja', [CopagosController::class, 'cargarCaja'])->name('cargarCaja');
        Route::get('/copagos/caja', [CopagosController::class, 'listarCaja'])->name('listarCaja');
        Route::get('/copagos/cruce', [CopagosController::class, 'obtenerCruce'])->name('cruce');
        Route::post('/copagos/notas', [CopagosController::class, 'guardarNota'])->name('guardarNota');
        Route::post('/copagos/notas/resuelto', [CopagosController::class, 'marcarResuelto'])->name('marcarResuelto');
        Route::post('/copagos/pacientes', [CopagosController::class, 'cargarPacientes'])->name('cargarPacientes');
        Route::post('/copagos/pacientes/pdf', [CopagosController::class, 'cargarPacientesPdf'])->name('cargarPacientesPdf');
        Route::post('/copagos/snapshot', [CopagosController::class, 'guardarSnapshot'])->name('guardarSnapshot');
        Route::post('/nombre', [CopagosController::class, 'corregirNombre'])->name('corregirNombre');
        Route::post('/cambiar-periodo', [CopagosController::class, 'cambiarPeriodo'])->name('cambiarPeriodo');
    });

    Route::middleware('can:links')->group(function () {
        //LINKS
        Route::get('/links/index', [LinksController::class, 'index'])->name('links.index');
        Route::get('/links/obtenerLinksImportacion', [LinksController::class, 'obtenerLinksImportacion']);
        Route::post('/links/crearNuevoLinkImportacion', [LinksController::class, 'crearNuevoLinkImportacion'])->middleware('can:links-editar');
        Route::post('/links/eliminarLinkImportacion', [LinksController::class, 'eliminarLinkImportacion'])->middleware('can:links-editar');
    });
});
