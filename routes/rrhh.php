<?php

use App\Http\Controllers\Core\HomeController;
use App\Http\Controllers\RRHH\PersonalController;
use App\Http\Controllers\RRHH\NovedadesController;
use App\Http\Controllers\RRHH\CalendarioServController;
use App\Http\Controllers\RRHH\DashboardController;
use App\Http\Controllers\RRHH\GeoController;
use App\Http\Controllers\Core\TicketController;
use App\Http\Controllers\RRHH\ParametrosController;
use App\Http\Controllers\RRHH\CronogramaController;
use App\Http\Controllers\RRHH\Cronograma\CronogramaController as CronogramaNuevoController;
use App\Http\Controllers\RRHH\DescriptivosController;
use App\Http\Controllers\RRHH\ZktecoController;
use App\Http\Controllers\RRHH\MedicosController;
use App\Http\Controllers\RRHH\EddController;
use App\Http\Controllers\RRHH\EvaluacionesController;
use App\Http\Controllers\RRHH\VotacionesController;
use Faker\Provider\Person;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:organigrama.ver'])->prefix('organigrama')->name('organigrama.')->group(function () {
    Route::get('/', [\App\Http\Controllers\RRHH\OrganigramaController::class, 'index'])->name('index');
    Route::get('/datos', [\App\Http\Controllers\RRHH\OrganigramaController::class, 'datos'])->name('datos');
    Route::middleware('can:organigrama.editar')->group(function () {
        Route::post('/posiciones', [\App\Http\Controllers\RRHH\OrganigramaController::class, 'store'])->name('store');
        Route::put('/posiciones/{posicion}', [\App\Http\Controllers\RRHH\OrganigramaController::class, 'update'])->name('update');
        Route::delete('/posiciones/{posicion}', [\App\Http\Controllers\RRHH\OrganigramaController::class, 'destroy'])->name('destroy');
    });
});

Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [HomeController::class, 'dashboard'])
        ->name('dashboard');

    Route::get('/nomina', [PersonalController::class, 'nominaPersonal'])
        ->name('nominaPersonal');

    Route::get('/nominaPersonalBaja', [PersonalController::class, 'nominaPersonalBaja'])
        ->name('nominaPersonalBaja');

    Route::get('/cronograma', [PersonalController::class, 'cronogramaPersonal'])
        ->name('cronogramaPersonal');

    Route::get('/registroAsistencia', [PersonalController::class, 'registroAsistencia'])
        ->name('registroAsistencia');

    Route::get('/controlAsistencia', [PersonalController::class, 'controlAsistencia'])
        ->name('controlAsistencia');

    Route::get('/configuraciones', [PersonalController::class, 'configuraciones'])
        ->name('configuraciones');

    Route::get('/administrarUsuarios', [PersonalController::class, 'administrarUsuarios'])
        ->name('administrarUsuarios');

    Route::get('/solicitudes', [PersonalController::class, 'solicitudes'])
        ->name('personal.solicitudes');


    Route::get('/registroNovedades', [NovedadesController::class, 'registroNovedades'])
        ->name('registroNovedades');

    Route::get('/controlNovedades', [NovedadesController::class, 'controlNovedades'])
        ->name('controlNovedades');

    Route::get(
        '/novedades/exportarExcel',
        [NovedadesController::class, 'exportarExcel']
    )->name('novedades.exportarExcel');

    Route::get(
        '/novedades/exportarExcelHist',
        [NovedadesController::class, 'exportarExcelHist']
    )->name('novedades.exportarExcelHist');

    Route::get('/configNovedades', [NovedadesController::class, 'configNovedades'])
        ->name('configNovedades');

    Route::get('/ayuda', [HomeController::class, 'ayuda'])
        ->name('ayuda');

    Route::get('/calendario-servicios', [CalendarioServController::class, 'calendarioServicios'])
        ->name('calendarioServicios');

    Route::get('/calendario/verDetalleEvento', [CalendarioServController::class, 'verDetalleEvento'])
        ->name('calendario.verDetalleEvento');

    //RUTAS DE SP PERSONAL
    Route::get('/home/dashboardDiario', [HomeController::class, 'cargarDashboardDiario']);

    Route::get('/home/misOperaciones', [HomeController::class, 'cargarMisOperaciones']);

    Route::get('/areas/lista', [PersonalController::class, 'listarAreas'])
        ->name('areas.lista');

    Route::get('/categorias-empleados/lista', [PersonalController::class, 'listarCategorias'])
        ->name('categorias.lista');

    Route::get('/convenios/lista', [PersonalController::class, 'listarTipoConvenio'])
        ->name('convenios.lista');

    Route::get('/regimenes/lista', [PersonalController::class, 'listarRegimenes'])
        ->name('regimenes.lista');

    Route::get('/estados/lista', [PersonalController::class, 'listarEstados'])
        ->name('estados.lista');

    Route::get('/roles-empleados/por-categoria/{id}', [PersonalController::class, 'listarRolesXCategoria'])
        ->name('roles.lista');

    Route::get('/obra-social/lista', [PersonalController::class, 'listarObraSocial'])
        ->name('obraSocial.lista');

    // dentro del grupo /rrhh (rrhh.)
    Route::post('/personal/alta', [PersonalController::class, 'guardarAltaPersonal'])->name('guardarAltaPersonal');
    Route::get("/personal/obtenerPuestoTrabajoActivos", [PersonalController::class, "obtenerPuestoTrabajoActivos"]);
    Route::get("/personal/obtenerCategoriasActivas", [PersonalController::class, "obtenerCategoriasActivas"]);
    Route::get("/personal/obtenerRegimenesActivos", [PersonalController::class, "obtenerRegimenesActivos"]);
    Route::post('/personal/actualizarCampoLegajo', [PersonalController::class, 'actualizarCampoLegajo'])->name('actualizarCampoLegajo');

    Route::get('/personal/exportarListaColabDatatable', [PersonalController::class, 'exportarListaColabDatatable']);

    Route::get('/personal/exportarListaColabBajaDatatable', [PersonalController::class, 'exportarListaColabBajaDatatable']);

    Route::get('/personal/listar', [PersonalController::class, 'listar']);

    Route::get('/personal/obtenerPersonalDependencia', [PersonalController::class, 'obtenerPersonalDependencia']);
    Route::get('/personal/obtenerPersonalMonotributista', [PersonalController::class, 'obtenerPersonalMonotributista']);
    Route::get("/personal/monotributistasView", [PersonalController::class, 'monotributistasView'])->name('monotributistas');

    Route::get('/personal/listarCargaMasiva', [PersonalController::class, 'listarCargaMasiva'])
        ->name('personal.listarCargaMasiva');

    Route::get('/personal/listarPersonalBaja', [PersonalController::class, 'listarPersonalBaja'])
        ->name('personal.listarPersonalBaja');

    Route::get('/personal/verLegajo', [PersonalController::class, 'verLegajo'])->name('verLegajo');
    Route::get('/personal/verNovedadesLegajo', [PersonalController::class, 'verNovedadesLegajo'])->name('verNovedadesLegajo');
    Route::get('/legajo/prestamos', [PersonalController::class, 'listarPrestamosLegajo'])->name('legajo.prestamos');
    Route::get('/legajo/prestamos/cuotas', [PersonalController::class, 'listarCuotasPrestamo'])->name('legajo.prestamos.cuotas');

    Route::post('/personal/guardarEdicionLegajo', [PersonalController::class, 'guardarEdicionLegajo'])->name('guardarEdicionLegajo');
    Route::post('/personal/asignarPuestoTramo', [PersonalController::class, 'asignarPuestoTramo'])->name('asignarPuestoTramo');

    Route::post('/descriptivos/cambiarEstadoDescriptivo', [DescriptivosController::class, 'cambiarEstadoDescriptivo'])
        ->name('cambiarEstadoDescriptivo');

    Route::get('/personal/listarFamiliares', [PersonalController::class, 'listarFamiliares']);

    Route::get('/personal/editarFamiliares', [PersonalController::class, 'editarFamiliares']);

    Route::post('/personal/quitarFamiliares', [PersonalController::class, 'quitarFamiliares']);

    Route::post('/personal/agregarFamiliares', [PersonalController::class, 'agregarFamiliares']);

    Route::post('/personal/baja/{legajo}', [PersonalController::class, 'bajaEmpleado'])
        ->name('personal.baja');

    Route::get('/personal/miLegajo', [PersonalController::class, 'miLegajo'])
        ->name('miLegajo');

    Route::get('/verMiLegajo', [PersonalController::class, 'verMiLegajo'])->middleware('auth');

    Route::post('/actualizarMiLegajo', [PersonalController::class, 'actualizarMiLegajo'])
        ->middleware('auth');

    Route::post('/mi-legajo/foto/actualizar', [PersonalController::class, 'actualizarFotoLegajo'])->name('miLegajo.actualizarFoto');

    Route::get('/mi-legajo/foto', [PersonalController::class, 'obtenerFotoLegajo']);

    Route::post('/personal/{legajo}/actualizar', [PersonalController::class, 'actualizarLegajoColaborador']);

    Route::get('/novedades/historial/{legajo}', [PersonalController::class, 'historialNovedades']);

    Route::get('/novedades/historial/{legajo}', [PersonalController::class, 'historialNovedades']);

    Route::get('/servicios-empleados/por-area/{id}', [PersonalController::class, 'listarServiciosxArea'])
        ->name('personal.servicios');

    Route::put('/personal/{legajo}', [PersonalController::class, 'update']);

    Route::get('/usuarios/listar', [PersonalController::class, 'listarUsuarios']);

    Route::post('/usuarios/crear', [PersonalController::class, 'crearUsuario']);

    Route::get('/usuarios/obtener/{legajo}', [PersonalController::class, 'obtener']);

    Route::post('/usuarios/actualizar', [PersonalController::class, 'actualizar']);

    Route::post('/usuarios/baja', [PersonalController::class, 'baja']);

    Route::get('/requerimientos-alimentarios', [PersonalController::class, 'listaRequerimientos']);

    Route::get('/personal/{legajo}/req-alimenticios', [PersonalController::class, 'obtenerReqAlimenticios']);

    Route::post('/obra-social/crear', [PersonalController::class, 'registraNuevaOs'])
        ->name('obraSocial.registraNuevaOs');

    Route::get('/obra-social/administrarObraSociales', [PersonalController::class, 'administrarObraSociales'])
        ->name('obraSocial.administrarObraSociales');

    Route::get('/obra-social/{id}', [PersonalController::class, 'verObraSocial'])
        ->whereNumber('id');

    Route::post('/obra-social/editar', [PersonalController::class, 'editarObraSocial'])
        ->name('obraSocial.editar');

    Route::get('/personal/cuentasBancarias', [PersonalController::class, 'listarCuentasBancarias'])
        ->name('personal.cuentasBancarias');

    Route::post('/cuentas/actualizar', [PersonalController::class, 'actualizarDatosCuentasBancarias']);

    Route::post('/cuentas/eliminar', [PersonalController::class, 'eliminarCuentaBancaria']);

    Route::post('/cuentas/crear', [PersonalController::class, 'crearCuentaBancaria']);

    Route::post('/cuentas/priorizar', [PersonalController::class, 'priorizarCuentaBancaria']);

    Route::post('/cambiarCondicionVinculo', [PersonalController::class, 'cambiarCondicionVinculo'])->name('cambiarCondicionVinculo');

    //RUTAS DE SP NOVEDADES

    Route::get('/novedades/lista', [NovedadesController::class, 'listarNovedades'])
        ->name('novedades.lista');

    Route::get('/novedades/listarConceptos', [NovedadesController::class, 'cargarTablaNovedades'])
        ->name('novedades.data');

    Route::post('/novedades/registrar', [NovedadesController::class, 'registrarNovedad'])->name('novedades.store');


    Route::get('/novedades/listarNovedadesPorArea', [NovedadesController::class, 'listarNovedadesPorArea'])
        ->name('novedades.listarNovedadesPorArea');

    Route::get('/novedades/historico', [NovedadesController::class, 'vistaHistorico'])
        ->name('novedades.historico');

    Route::get('/novedades/historicoNovedades', [NovedadesController::class, 'listarHistoricoNovedades'])
        ->name('novedades.historicoNovedades');

    Route::get('/novedades/listarMisNovedades', [NovedadesController::class, 'listarMisNovedades'])
        ->name('novedades.listarMisNovedades');

    Route::get(
        '/personal/info/{legajo}',
        [PersonalController::class, 'infoMinimaEmpleado']
    )->name('personal.info');

    Route::get('/novedades/{codigo}', [NovedadesController::class, 'verNovedad'])
        ->whereNumber('codigo');

    Route::post('/novedades/alta-novedad', [NovedadesController::class, 'altaNuevaNovedad']);

    Route::post(
        '/novedades/subir-comprobante',
        [NovedadesController::class, 'subirComprobante']
    )->name('novedades.subirComprobante');

    Route::get(
        '/novedades/{id}/comprobantes',
        [NovedadesController::class, 'listarComprobantes']
    );

    Route::get(
        '/comprobantes/{id}/ver',
        [NovedadesController::class, 'verComprobante']
    );

    Route::get('/novedades/selector', [NovedadesController::class, 'listarNovedadesSelector']);

    Route::get('/novedades/lista', [NovedadesController::class, 'listar']);

    Route::post('/novedades/registrar-masivo', [NovedadesController::class, 'registrarNovedadMasiva']);

    Route::get('/novedades/verDetalleRegistroNovedad/{idRegistro}', [NovedadesController::class, 'verDetalleRegistroNovedad']);

    Route::post('/novedades/anular', [NovedadesController::class, 'anular'])
        ->name('novedades.anular');

    Route::post('/novedades/actualizar', [NovedadesController::class, 'actualizar'])
        ->name('novedades.actualizar');

    Route::get('/novedades/misNovedades', [NovedadesController::class, 'misNovedades'])
        ->name('novedades.misNovedades');

    Route::post('/novedades/liquidarNovedades', [NovedadesController::class, 'liquidarNovedades']);

    Route::post('/novedades/crear', [NovedadesController::class, 'crearNuevoConceptoNovedad'])
        ->name('novedades.crearNuevoConceptoNovedad');

    Route::post('/novedades/editar', [NovedadesController::class, 'editarConceptoNovedad'])
        ->name('novedades.editarConceptoNovedad');

    Route::post('/registrarPrestamo', [NovedadesController::class, 'registrarPrestamo']);

    Route::get('/personal/exportarListaColab', [PersonalController::class, 'exportarListaColabDatatable'])->name('exportarListaColab');

    //SELECTORES
    Route::get('/obtenerAreasSelector', [PersonalController::class, 'obtenerAreasSelector']);
    Route::get('/obtenerTiposContrato', [PersonalController::class, 'obtenerTiposContrato']);
    Route::get('/obtenerServiciosPersonal', [PersonalController::class, 'obtenerServiciosPersonal']);

    //cronograma
    Route::get('/calendario/colaboradores-area', [CalendarioServController::class, 'listarColaboradoresArea']);
    Route::post('/calendario/guardar', [CalendarioServController::class, 'guardarEvento']);
    Route::get('/calendario/eventos/{idArea}', [CalendarioServController::class, 'obtenerEventos']);
    Route::post('/eventos/modificar', [CalendarioServController::class, 'modificarEvento']);
    Route::post('/calendario/reporte/exportar', [CalendarioServController::class, 'exportarReporte']);
    Route::post('/calendario/editarEvento', [CalendarioServController::class, 'editarEvento']);
    Route::post('/calendario/eliminarEvento', [CalendarioServController::class, 'eliminarEvento']);

    //dashboard
    Route::get('/dashboard/novedades-por-tipo', [DashboardController::class, 'novedadesPorTipo']);
    Route::get('/dashboard/colaboradores-activos', [DashboardController::class, 'colaboradoresActivos']);
    Route::get('/dashboard/colaboradores-baja', [DashboardController::class, 'colaboradoresBaja']);
    Route::get('/dashboard/novedades-historicos', [DashboardController::class, 'historicoNovedades']);
    Route::get('/dashboard/novedades-mes-actual', [DashboardController::class, 'novedadesMesActual']);
    Route::get('/dashboard/novedades-mas-frec', [DashboardController::class, 'novedadesMasFrecuente']);
    Route::get('/dashboard/novedades-menos-frec', [DashboardController::class, 'novedadesMenosFrecuente']);
    Route::get('/dashboard/area-mas-novedades', [DashboardController::class, 'areaMasNovedades']);
    Route::get('/dashboard/area-menos-novedades', [DashboardController::class, 'areaMenosNovedades']);
    Route::get('/dashboard/novedades-por-area', [DashboardController::class, 'novedadesPorArea']);
    Route::get('/dashboard/novedades-por-mes', [DashboardController::class, 'novedadesPorMes']);
    Route::get('/dashboard/top-empleados-novedades', [DashboardController::class, 'topEmpleadosNovedades']);
    Route::get('/dashboard/historico-colaboradores', [DashboardController::class, 'historicoColaboradores']);
    Route::get('/dashboard/tasa-rotacional', [DashboardController::class, 'tasaRotacional']);
    Route::get('/dashboard/totalAdelantosSueldos', [DashboardController::class, 'totalAdelantosSueldos']);
    Route::get('/dashboard/adelantosPorMes', [DashboardController::class, 'adelantosPorMes']);

    //API GEO
    Route::get('/geo/localidades', [GeoController::class, 'buscarLocalidades']);

    //solicitudes
    Route::post('/solicitudes/registrar', [PersonalController::class, 'registrarSolicitud'])
        ->name('solicitudes.registrar');

    Route::get('/personal/listarSolicitudes', [PersonalController::class, 'listarSolicitudes'])
        ->name('personal.listarSolicitudes');

    Route::get('/solicitudes/exportar-excel', [PersonalController::class, 'exportarSolicitudesExcel'])
        ->name('solicitudes.exportarExcel');

    Route::post('/personal/aprobarSolicitud', [PersonalController::class, 'aprobarSolicitud'])
        ->name('personal.aprobarSolicitud');

    Route::post('/personal/rechazarSolicitud', [PersonalController::class, 'rechazarSolicitud'])
        ->name('personal.rechazarSolicitud');

    Route::post('/personal/anularSolicitud', [PersonalController::class, 'anularSolicitud'])
        ->name('personal.anularSolicitud');

    Route::post('/personal/depositarAdelantos', [PersonalController::class, 'depositarAdelantos']);

    //tickets
    Route::post('/tickets/registrar', [TicketController::class, 'registrar'])
        ->name('tickets.registrar');

    Route::get('/tickets/lista', [TicketController::class, 'listar'])
        ->name('tickets.lista');

    Route::post('/tickets/resolver', [TicketController::class, 'resolver'])
        ->name('tickets.resolver');

    Route::get('/tickets/verChat', [TicketController::class, 'verChat']);

    Route::post('/tickets/responder', [TicketController::class, 'responderTicket']);

    //marcación de asistencia
    Route::get('/asistencia/tarja', [PersonalController::class, 'controlTarjas'])->name('controlTarjas');
    Route::post('/asistencia/ingreso', [PersonalController::class, 'enviarIngresoAsistencia']);
    Route::post('/asistencia/egreso', [PersonalController::class, 'enviarEgresoAsistencia']);

    //PARÁMETROS GENERALES
    Route::get('/ajustes/parametrización', [ParametrosController::class, 'configParametrosGenerales'])->name('parametrizacionesGenerales');
    Route::get('/configAreasView', [ParametrosController::class, 'configAreasView'])->name('configAreasView');
    Route::get('/configCategoriasView', [ParametrosController::class, 'configCategoriasView'])->name('configCategoriasView');
    Route::get('/configRegimenesView', [ParametrosController::class, 'configRegimenesView'])->name('configRegimenesView');

    Route::get('/servicios/listar', [ParametrosController::class, 'listarServiciosColab']);

    Route::post('/areas/crear', [ParametrosController::class, 'crearArea']);
    Route::get('/parametrizacion/verArea', [ParametrosController::class, 'verDetalleArea']);
    Route::post('/parametrizacion/editarArea', [ParametrosController::class, 'editarArea']);
    Route::delete('/areas/{id}', [ParametrosController::class, 'eliminarArea']);

    Route::post('/categorias/crear', [ParametrosController::class, 'crearCategoria']);
    Route::put('/categorias/{id}/campo', [ParametrosController::class, 'actualizarCampoCategoria']);

    Route::post('/servicios/crear', [ParametrosController::class, 'crearServicio']);
    Route::get('/parametrizacion/verServicio', [ParametrosController::class, 'verDetalleServicio']);
    Route::put('/servicios/{id}/campo', [ParametrosController::class, 'actualizarCampoServicio']);
    Route::delete('/servicio/{id}', [ParametrosController::class, 'eliminarServicio']);

    Route::get('/parametros/listarRegimenesColab', [ParametrosController::class, 'listarRegimenesColab']);
    Route::post('/parametros/crearRegimen', [ParametrosController::class, 'crearRegimen']);
    Route::put('/parametros/editarRegimen', [ParametrosController::class, 'editarRegimen']);
    Route::put('/parametros/editarHorasRegimen', [ParametrosController::class, 'editarHorasRegimen']);
    Route::post('/parametros/activarRegimen', [ParametrosController::class, 'activarRegimen']);

    Route::get('/turnos/por-area/{id}', [ParametrosController::class, 'listarTurnosxArea']);
    Route::post('/turnos/crear', [ParametrosController::class, 'crearTurno']);
    Route::put('/turnos/{id}/campo', [ParametrosController::class, 'actualizarCampoTurno']);

    Route::get('/funcionesAdicionales/por-area/{id}', [ParametrosController::class, 'listarFuncionesAdicxArea']);
    Route::post('/funciones-adicionales/crear', [ParametrosController::class, 'crearFuncionAdicional']);
    Route::put('/funcionesAdicionales/{id}/campo', [ParametrosController::class, 'actualizarCampoFuncionAdicional']);

    Route::put('/novedades/{id}/campo', [ParametrosController::class, 'editarCampoConcepto']);

    Route::put('/obras-sociales/{id}/campo', [ParametrosController::class, 'editarCamposObrasSociales']);

    Route::get('/contratos/obtenerTiposContratos', [ParametrosController::class, 'obtenerTiposContratos']);
    Route::get('/contratos/obtenerTiposContratosActivos', [ParametrosController::class, 'obtenerTiposContratosActivos']);
    Route::post('/contratos/registrarNuevoTipoContrato', [ParametrosController::class, 'registrarNuevoTipoContrato']);
    Route::put('/contratos/editarNombreTipoContrato', [ParametrosController::class, 'editarNombreTipoContrato']);
    Route::put('/contratos/editarEstadoTipoContrato', [ParametrosController::class, 'editarEstadoTipoContrato']);

    Route::get('/puestos/configPuestosView', [ParametrosController::class, 'configPuestosView'])->name('configPuestosView');
    Route::get('/puestos/obtenerTodosPuestos', [ParametrosController::class, 'obtenerTodosPuestos']);
    Route::post('/puestos/guardarPuesto', [ParametrosController::class, 'guardarPuesto']);
    Route::post('/puestos/actualizarCampoPuesto', [ParametrosController::class, 'actualizarCampoPuesto']);

    Route::get('/personal/listarPuestosLegajo/{id_personal}', [PersonalController::class, 'listarPuestosLegajo'])->name('personal.listarPuestosLegajo');
    Route::post('/personal/agregarPuestoTramo',         [PersonalController::class, 'agregarPuestoTramo'])->name('personal.agregarPuestoTramo');
    Route::post('/personal/actualizarCampoPuestoTramo', [PersonalController::class, 'actualizarCampoPuestoTramo'])->name('personal.actualizarCampoPuestoTramo');
    Route::post('/personal/cerrarPuestoTramo',          [PersonalController::class, 'cerrarPuestoTramo'])->name('personal.cerrarPuestoTramo');
    Route::post('/personal/quitarPuestoTramo',          [PersonalController::class, 'quitarPuestoTramo'])->name('personal.quitarPuestoTramo');

    // CRONOGRAMA DE TRABAJO (módulo nuevo, tablas CRONOG_ y SP_CRONOG_)
    Route::prefix('cronograma')->name('cronograma.')->controller(CronogramaNuevoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/datos', 'datos')->name('datos');
        Route::get('/periodos', 'periodos')->name('periodos');
        Route::get('/grilla/{periodo}', 'grilla')->name('grilla');

        Route::post('/periodos', 'abrirPeriodo')->name('periodos.abrir');
        Route::post('/periodos/anio', 'abrirAnio')->name('periodos.anio');
        Route::patch('/periodos/{periodo}/visible', 'visiblePeriodo')->name('periodos.visible');
        Route::delete('/periodos/{periodo}', 'eliminarPeriodo')->name('periodos.eliminar');

        Route::post('/dotacion', 'guardarDotacion')->name('dotacion');
        Route::post('/slots', 'asignarSlot')->name('slots.asignar');
        Route::patch('/slots/{id}/persona', 'cambiarSlot')->whereNumber('id')->name('slots.cambiar');
        Route::patch('/slots/{id}/rol', 'rolSlot')->whereNumber('id')->name('slots.rol');
        Route::patch('/slots/{id}/mover', 'moverSlot')->whereNumber('id')->name('slots.mover');
        Route::delete('/slots/{id}', 'quitarSlot')->whereNumber('id')->name('slots.quitar');
        Route::delete('/slots/{id}/dias', 'limpiarSlot')->whereNumber('id')->name('slots.limpiar');
        Route::post('/slots/{id}/dias', 'guardarDias')->whereNumber('id')->name('slots.dias');
        Route::post('/copiar-mes', 'copiarMes')->name('copiarMes');
        Route::post('/restaurar', 'restaurar')->name('restaurar');

        Route::patch('/conceptos/{id}', 'editarConcepto')->whereNumber('id')->name('conceptos.editar');
        Route::patch('/feriados/{id}', 'editarFeriado')->whereNumber('id')->name('feriados.editar');
    });

    //CRONOGRAMAS DE TRABAJO (versión anterior, se retira en la fase 6)
    Route::get('/cronogramaTrabajo', [CronogramaController::class, 'viewCronograma'])->name('cronogramaTrabajo');
    Route::get('/cronogramaAreas', [CronogramaController::class, 'viewCronogramaAreas'])->name('viewCronogramaAreas');

    // CT FERIADOS
    Route::patch('/actualizarCaracterCronoFeriado', [CronogramaController::class, 'actualizarCaracterCronoFeriado'])->name('actualizarCaracterCronoFeriado');
    Route::patch('/actualizarVerificadoCronoFeriado', [CronogramaController::class, 'actualizarVerificadoCronoFeriado'])->name('actualizarVerificadoCronoFeriado');

    //CT PERIODOS
    Route::get('/listarCronoPeriodo', [CronogramaController::class, 'listarCronoPeriodo'])->name('listarCronoPeriodo');
    Route::post('/abrirCronoPeriodo', [CronogramaController::class, 'abrirCronoPeriodo'])->name('abrirCronoPeriodo');
    Route::post('/abrirAnnioCronoPeriodo', [CronogramaController::class, 'abrirAnnioPeriodo'])->name('abrirAnnioCronoPeriodo');
    Route::patch('/cronoPeriodo/{periodo}/visible', [CronogramaController::class, 'toggleVisible'])->name('toggleVisible');
    Route::delete('/cronoPeriodo/{periodo}', [CronogramaController::class, 'eliminar'])->name('eliminar');
    Route::get('/listarCronoPeriodosVisibles', [CronogramaController::class, 'listarCronoPeriodosVisibles'])->name('listarCronoPeriodosVisibles');

    // CT GRILLA / PUESTOS
    Route::get('/listarCronoGrilla', [CronogramaController::class, 'listarCronoGrilla'])->name('listarCronoGrilla');
    Route::post('/crearCronoPuesto', [CronogramaController::class, 'crearCronoPuesto'])->name('crearCronoPuesto');
    Route::patch('/ajustarCantidadCronoPuesto', [CronogramaController::class, 'ajustarCantidadCronoPuesto'])->name('ajustarCantidadCronoPuesto');
    Route::patch('/ajustarDotacionCronoPuesto', [CronogramaController::class, 'ajustarDotacionCronoPuesto'])->name('ajustarDotacionCronoPuesto');
    Route::delete('/eliminarCronoPuesto', [CronogramaController::class, 'eliminarCronoPuesto'])->name('eliminarCronoPuesto');

    // CT AREAS/SERVICIOS/TURNOS (Cronogramas)
    Route::get('/listarCronoAreasActivas', [CronogramaController::class, 'listarCronoAreasActivas'])->name('listarCronoAreasActivas');
    Route::get('/listarCronoServiciosActivos/{idArea}', [CronogramaController::class, 'listarCronoServiciosActivos'])->name('listarCronoServiciosActivos');
    Route::get('/listarCronoTurnosActivos/{idArea}', [CronogramaController::class, 'listarCronoTurnosActivos'])->name('listarCronoTurnosActivos');

    // CT PICKER PERSONAS
    Route::get('/buscarCronoEmpleados', [CronogramaController::class, 'buscarCronoEmpleados'])->name('buscarCronoEmpleados');
    Route::post('/asignarCronoSlot', [CronogramaController::class, 'asignarCronoSlot'])->name('asignarCronoSlot');
    Route::post('/quitarCronoSlot', [CronogramaController::class, 'quitarCronoSlot'])->name('quitarCronoSlot');

    // CT CELDA NOVEDAD
    Route::get('/listarCronoNovedadesActivas', [CronogramaController::class, 'listarCronoNovedadesActivas'])->name('listarCronoNovedadesActivas');
    Route::get('/listarCronoAsignacionesDia', [CronogramaController::class, 'listarCronoAsignacionesDia'])->name('listarCronoAsignacionesDia');
    Route::patch('/actualizarCronoCeldaNovedad', [CronogramaController::class, 'actualizarCronoCeldaNovedad'])->name('actualizarCronoCeldaNovedad');

    // CT FUNCIONES DIA
    Route::get('/listarCronoFuncionesActivas/{idArea}', [CronogramaController::class, 'listarCronoFuncionesActivas'])->name('listarCronoFuncionesActivas');
    Route::get('/listarCronoSlotFuncionesDia', [CronogramaController::class, 'listarCronoSlotFuncionesDia'])->name('listarCronoSlotFuncionesDia');
    Route::patch('/actualizarCronoSlotFuncionDia', [CronogramaController::class, 'actualizarCronoSlotFuncionDia'])->name('actualizarCronoSlotFuncionDia');

    // CT PINCEL
    Route::post('/pintarCronoSlotRango', [CronogramaController::class, 'pintarCronoSlotRango'])->name('pintarCronoSlotRango');

    // CT COPIAR MES ANTERIOR
    Route::post('/copiarCronoMesAnterior', [CronogramaController::class, 'copiarCronoMesAnterior'])->name('copiarCronoMesAnterior');

    // CT CONFLICTOS
    Route::get('/listarCronoConflictos', [CronogramaController::class, 'listarCronoConflictos'])->name('listarCronoConflictos');

    //ZKTECO RELOJ
    Route::get('/zkteco', [ZktecoController::class, 'index'])->name('zkteco');
    Route::get('/zkteco/marcaciones', [ZktecoController::class, 'marcaciones'])->name('zkteco.marcaciones');
    Route::get('/zkteco/probar-conexion', [ZktecoController::class, 'probarConexion']);
    Route::get('/zkteco/probar-lectura', [ZktecoController::class, 'probarLectura']);
    Route::get('/zkteco/diagnostico', [ZktecoController::class, 'diagnostico']);
    Route::get('/zkteco/probar-usuarios', [ZktecoController::class, 'probarUsuarios']);
    Route::get('/zkteco/sincronizar', [ZktecoController::class, 'sincronizar']);
    Route::post('/zkteco/sincronizar', [ZktecoController::class, 'sincronizar'])->name('zkteco.sincronizar');
    Route::get('zkteco/marcaciones/exportar', [ZktecoController::class, 'exportarTarja'])->name('marcaciones.exportar');

    //MEDICOS
    Route::get('/medicos', [MedicosController::class, 'medicosView'])->name('medicos');
    Route::get('/medicos/obtenerMedicos', [MedicosController::class, 'obtenerListaMedicos']);
    Route::get('/medicos/obtenerLegajo/{idMedico}', [MedicosController::class, 'obtenerLegajoMedico']);
    Route::get('/medicos/obtenerServicios', [MedicosController::class, 'obtenerServiciosMedicos']);
    Route::put('/medicos/registrarNuevoMedico', [MedicosController::class, 'registrarNuevoMedico']);

    //DESCRIPTIVOS
    Route::prefix('descriptivos')->name('descriptivos.')->group(function () {
        Route::get('/index', [DescriptivosController::class, 'index'])->name('index');
        Route::get('/miDescriptivo', [DescriptivosController::class, 'miDescriptivo'])->name('miDescriptivo');
        Route::get('/obtenerDescriptivos', [DescriptivosController::class, 'obtenerDescriptivos']);
        Route::get('/verDetalleDescriptivo', [DescriptivosController::class, 'verDetalleDescriptivo']);
        Route::post('/altaDescriptivo', [DescriptivosController::class, 'altaDescriptivo']);
        Route::get('/mi-descriptivo/datos',    [DescriptivosController::class, 'verMiDescriptivo'])->name('verMiDescriptivo');
        Route::post('/mi-descriptivo/aceptar', [DescriptivosController::class, 'aceptarMiDescriptivo'])->name('aceptarMiDescriptivo');
        Route::post('/editarDescriptivo', [DescriptivosController::class, 'editarDescriptivo'])->name('editarDescriptivo');
        Route::post('/generarNuevaVersion', [DescriptivosController::class, 'generarNuevaVersionDescriptivo']);
        Route::post('/eliminar', [DescriptivosController::class, 'eliminarDescriptivo']);
        Route::get('/exportar', [DescriptivosController::class, 'exportarDescriptivos']);
        Route::get('/{id}/pdf', [DescriptivosController::class, 'exportarDescriptivoPdf'])->whereNumber('id');
    });

    // EVALUACIÓN DE DESEMPEÑO
    Route::prefix('edd')->name('edd.')->controller(EvaluacionesController::class)->group(function () {
        Route::get('/index', 'index')->name('index');
        Route::get('/misEvaluaciones', 'misEvaluaciones')->name('misEvaluaciones');
        Route::get('/formularioEvaluacion/{id}', 'formularioEvaluacion')->whereNumber('id')->name('formularioEvaluacion');
        Route::get('/misEvaluaciones/listar', 'listarMisEvaluaciones')->name('misEvaluaciones.listar');
        Route::get('/index/listar', 'listarPanel')->name('panel.listar');
        Route::get('/formularioEvaluacion/{id}/respuestas', 'obtenerRespuestas')->whereNumber('id')->name('respuestas');
        Route::post('/formularioEvaluacion/{id}/guardar', 'guardarBorrador')->whereNumber('id')->name('guardar');
        Route::post('/formularioEvaluacion/{id}/enviar', 'enviarEvaluacion')->whereNumber('id')->name('enviar');
        Route::post('/formularioEvaluacion/{id}/firmar', 'firmarEvaluacion')->whereNumber('id')->name('firmar');
        Route::post('/generar', 'generarPeriodo')->name('generar');
        Route::get('/{id}/candidatos', 'listarCandidatos')->whereNumber('id')->name('candidatos');
        Route::post('/{id}/evaluador', 'asignarEvaluador')->whereNumber('id')->name('asignarEvaluador');
    });

    //VOTACIONES
    Route::get('/verVotaciones', [VotacionesController::class, 'verVotaciones'])->name('votaciones.verVotaciones');
    Route::get('/obtenerRespuestas', [VotacionesController::class, 'obtenerRespuestas'])->name('votaciones.obtenerRespuestas');
    Route::get('/mejores3xGrupo', [VotacionesController::class, 'mejores3xGrupo'])->name('votaciones.mejores3xGrupo');
    Route::get('/listarAsistencias', [VotacionesController::class, 'listarAsistencias'])->name('votaciones.listarAsistencias');
    Route::get('/votaciones/resultadosxGrupo', [VotacionesController::class, 'obtenerResultadosxGrupo'])->name('rrhh.resultadosxGrupo');
    Route::get('/eventos/exportarConfirmacionesExcel',[VotacionesController::class, 'exportarConfirmacionesExcel'])->name('eventos.exportarConfirmacionesExcel');
});

Route::middleware(['dashboard.publico'])->group(function () {
    Route::get('/guiaInterna/{token}', [PersonalController::class, 'flyerPublico'])->name('flyerPublico');
    Route::get('/votacionEntrePares/{token}', [VotacionesController::class, 'index'])->name('votacionEntrePares.index');
    Route::get('/obtenerColaboradoresxGrupo/{token}', [VotacionesController::class, 'obtenerColaboradoresxGrupo'])->name('votacionEntrePares.obtenerColaboradoresxGrupo');
    Route::post('/votaciones/validarDni/{token}', [VotacionesController::class, 'validarDniVotacion'])->middleware('throttle:10,1')->name('votaciones.validarDni');
    Route::post('/votaciones/emitirVoto/{token}', [VotacionesController::class, 'emitirVoto'])->middleware('throttle:10,1')->name('votaciones.emitirVoto');
});
