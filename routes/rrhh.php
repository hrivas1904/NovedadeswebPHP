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
        ->name('dashboard')->middleware('can:administrar');

    Route::get('/dashboard/datos', [DashboardController::class, 'datos'])->middleware('can:administrar');

    Route::get('/nomina', [PersonalController::class, 'nominaPersonal'])
        ->name('nominaPersonal')->middleware('can:gestionar-personal');

    Route::get('/nominaPersonalBaja', [PersonalController::class, 'nominaPersonalBaja'])
        ->name('nominaPersonalBaja')->middleware('can:gestionar-personal');

    Route::get('/cronograma', [PersonalController::class, 'cronogramaPersonal'])
        ->name('cronogramaPersonal');

    Route::get('/registroAsistencia', [PersonalController::class, 'registroAsistencia'])
        ->name('registroAsistencia');

    Route::get('/controlAsistencia', [PersonalController::class, 'controlAsistencia'])
        ->name('controlAsistencia');

    Route::get('/configuraciones', [PersonalController::class, 'configuraciones'])
        ->name('configuraciones')->middleware('can:administrar');

    Route::get('/administrarUsuarios', [PersonalController::class, 'administrarUsuarios'])
        ->name('administrarUsuarios')->middleware('can:administrar');

    Route::get('/solicitudes', [PersonalController::class, 'solicitudes'])
        ->name('personal.solicitudes');


    Route::get('/registroNovedades', [NovedadesController::class, 'registroNovedades'])
        ->name('registroNovedades')->middleware('can:gestionar-personal');

    Route::get('/controlNovedades', [NovedadesController::class, 'controlNovedades'])
        ->name('controlNovedades')->middleware('can:gestionar-personal');

    Route::get(
        '/novedades/exportarExcel',
        [NovedadesController::class, 'exportarExcel']
    )->name('novedades.exportarExcel')->middleware('can:gestionar-personal');

    Route::get(
        '/novedades/exportarExcelHist',
        [NovedadesController::class, 'exportarExcelHist']
    )->name('novedades.exportarExcelHist')->middleware('can:gestionar-personal');

    Route::get('/configNovedades', [NovedadesController::class, 'configNovedades'])
        ->name('configNovedades')->middleware('can:administrar');

    Route::get('/ayuda', [HomeController::class, 'ayuda'])
        ->name('ayuda');

    Route::get('/calendario-servicios', [CalendarioServController::class, 'calendarioServicios'])
        ->name('calendarioServicios')->middleware('can:calendario-servicios');

    Route::get('/calendario/verDetalleEvento', [CalendarioServController::class, 'verDetalleEvento'])
        ->name('calendario.verDetalleEvento')->middleware('can:calendario-servicios');

    //RUTAS DE SP PERSONAL
    Route::get('/home/dashboardDiario', [HomeController::class, 'cargarDashboardDiario'])->middleware('can:administrar');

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
    Route::post('/personal/alta', [PersonalController::class, 'guardarAltaPersonal'])->name('guardarAltaPersonal')->middleware('can:administrar');
    Route::get("/personal/obtenerPuestoTrabajoActivos", [PersonalController::class, "obtenerPuestoTrabajoActivos"]);
    Route::get("/personal/obtenerCategoriasActivas", [PersonalController::class, "obtenerCategoriasActivas"]);
    Route::get("/personal/obtenerRegimenesActivos", [PersonalController::class, "obtenerRegimenesActivos"]);
    Route::post('/personal/actualizarCampoLegajo', [PersonalController::class, 'actualizarCampoLegajo'])->name('actualizarCampoLegajo')->middleware('can:gestionar-personal');

    Route::get('/personal/exportarListaColabDatatable', [PersonalController::class, 'exportarListaColabDatatable'])->middleware('can:gestionar-personal');

    Route::get('/personal/exportarListaColabBajaDatatable', [PersonalController::class, 'exportarListaColabBajaDatatable'])->middleware('can:gestionar-personal');

    Route::get('/personal/listar', [PersonalController::class, 'listar']);

    Route::get('/personal/obtenerPersonalDependencia', [PersonalController::class, 'obtenerPersonalDependencia'])->middleware('can:gestionar-personal');
    Route::get('/personal/obtenerPersonalMonotributista', [PersonalController::class, 'obtenerPersonalMonotributista'])->middleware('can:administrar');
    Route::get("/personal/monotributistasView", [PersonalController::class, 'monotributistasView'])->name('monotributistas')->middleware('can:administrar');

    Route::get('/personal/listarCargaMasiva', [PersonalController::class, 'listarCargaMasiva'])
        ->name('personal.listarCargaMasiva')->middleware('can:gestionar-personal');

    Route::get('/personal/listarPersonalBaja', [PersonalController::class, 'listarPersonalBaja'])
        ->name('personal.listarPersonalBaja')->middleware('can:gestionar-personal');

    Route::get('/personal/verLegajo', [PersonalController::class, 'verLegajo'])->name('verLegajo')->middleware('can:gestionar-personal');
    Route::get('/personal/verNovedadesLegajo', [PersonalController::class, 'verNovedadesLegajo'])->name('verNovedadesLegajo')->middleware(['can:gestionar-personal', 'legajo:legajo,p_legajo']);
    Route::get('/legajo/prestamos', [PersonalController::class, 'listarPrestamosLegajo'])->name('legajo.prestamos')->middleware(['can:gestionar-personal', 'legajo']);
    Route::get('/legajo/prestamos/cuotas', [PersonalController::class, 'listarCuotasPrestamo'])->name('legajo.prestamos.cuotas')->middleware(['can:gestionar-personal', 'legajo']);

    Route::post('/personal/guardarEdicionLegajo', [PersonalController::class, 'guardarEdicionLegajo'])->name('guardarEdicionLegajo')->middleware('can:administrar');
    Route::post('/personal/asignarPuestoTramo', [PersonalController::class, 'asignarPuestoTramo'])->name('asignarPuestoTramo')->middleware('can:administrar');

    Route::post('/descriptivos/cambiarEstadoDescriptivo', [DescriptivosController::class, 'cambiarEstadoDescriptivo'])
        ->name('cambiarEstadoDescriptivo');

    Route::get('/personal/listarFamiliares', [PersonalController::class, 'listarFamiliares'])->middleware('legajo');

    Route::get('/personal/editarFamiliares', [PersonalController::class, 'editarFamiliares'])->middleware('legajo');

    Route::post('/personal/quitarFamiliares', [PersonalController::class, 'quitarFamiliares'])->middleware('legajo');

    Route::post('/personal/agregarFamiliares', [PersonalController::class, 'agregarFamiliares'])->middleware('legajo');

    Route::post('/personal/baja/{legajo}', [PersonalController::class, 'bajaEmpleado'])
        ->name('personal.baja')->middleware('can:administrar');

    Route::get('/personal/miLegajo', [PersonalController::class, 'miLegajo'])
        ->name('miLegajo');

    Route::get('/verMiLegajo', [PersonalController::class, 'verMiLegajo'])->middleware('auth');

    Route::post('/actualizarMiLegajo', [PersonalController::class, 'actualizarMiLegajo'])
        ->middleware('auth');

    Route::post('/mi-legajo/foto/actualizar', [PersonalController::class, 'actualizarFotoLegajo'])->name('miLegajo.actualizarFoto');

    Route::get('/mi-legajo/foto', [PersonalController::class, 'obtenerFotoLegajo']);

    Route::post('/personal/{legajo}/actualizar', [PersonalController::class, 'actualizarLegajoColaborador'])->middleware('can:administrar');

    Route::get('/novedades/historial/{legajo}', [PersonalController::class, 'historialNovedades'])->middleware('legajo');

    Route::get('/novedades/historial/{legajo}', [PersonalController::class, 'historialNovedades'])->middleware('legajo');

    Route::get('/servicios-empleados/por-area/{id}', [PersonalController::class, 'listarServiciosxArea'])
        ->name('personal.servicios');


    Route::get('/usuarios/listar', [PersonalController::class, 'listarUsuarios'])->middleware('can:administrar');

    Route::post('/usuarios/crear', [PersonalController::class, 'crearUsuario'])->middleware('can:administrar');

    Route::get('/usuarios/obtener/{legajo}', [PersonalController::class, 'obtener'])->middleware('can:administrar');

    Route::post('/usuarios/actualizar', [PersonalController::class, 'actualizar'])->middleware('can:administrar');

    Route::post('/usuarios/baja', [PersonalController::class, 'baja'])->middleware('can:administrar');

    Route::get('/requerimientos-alimentarios', [PersonalController::class, 'listaRequerimientos']);

    Route::get('/personal/{legajo}/req-alimenticios', [PersonalController::class, 'obtenerReqAlimenticios'])->middleware('legajo');

    Route::post('/obra-social/crear', [PersonalController::class, 'registraNuevaOs'])
        ->name('obraSocial.registraNuevaOs')->middleware('can:administrar');

    Route::get('/obra-social/administrarObraSociales', [PersonalController::class, 'administrarObraSociales'])
        ->name('obraSocial.administrarObraSociales')->middleware('can:administrar');

    Route::get('/obra-social/{id}', [PersonalController::class, 'verObraSocial'])
        ->whereNumber('id');

    Route::post('/obra-social/editar', [PersonalController::class, 'editarObraSocial'])
        ->name('obraSocial.editar')->middleware('can:administrar');

    Route::get('/personal/cuentasBancarias', [PersonalController::class, 'listarCuentasBancarias'])
        ->name('personal.cuentasBancarias')->middleware(['can:gestionar-personal', 'legajo']);

    Route::post('/cuentas/actualizar', [PersonalController::class, 'actualizarDatosCuentasBancarias'])->middleware('can:gestionar-personal');

    Route::post('/cuentas/eliminar', [PersonalController::class, 'eliminarCuentaBancaria'])->middleware('can:gestionar-personal');

    Route::post('/cuentas/crear', [PersonalController::class, 'crearCuentaBancaria'])->middleware(['can:gestionar-personal', 'legajo']);

    Route::post('/cuentas/priorizar', [PersonalController::class, 'priorizarCuentaBancaria'])->middleware(['can:gestionar-personal', 'legajo']);

    Route::post('/cambiarCondicionVinculo', [PersonalController::class, 'cambiarCondicionVinculo'])->name('cambiarCondicionVinculo')->middleware('can:administrar');

    Route::get('personal/previaBaja/{id_vinculo}', [PersonalController::class, 'previaBaja'])->name('personal.previaBaja');
    Route::post('personal/registrarBaja', [PersonalController::class, 'registrarBaja'])->name('personal.registrarBaja');
    Route::post('personal/anularBaja', [PersonalController::class, 'anularBaja'])->name('personal.anularBaja');

    //RUTAS DE SP NOVEDADES

    Route::get('/novedades/lista', [NovedadesController::class, 'listarNovedades'])
        ->name('novedades.lista');

    Route::get('/novedades/listarConceptos', [NovedadesController::class, 'cargarTablaNovedades'])
        ->name('novedades.data')->middleware('can:administrar');

    Route::post('/novedades/registrar', [NovedadesController::class, 'registrarNovedad'])->name('novedades.store')->middleware(['can:gestionar-personal', 'legajo']);


    Route::get('/novedades/listarNovedadesPorArea', [NovedadesController::class, 'listarNovedadesPorArea'])
        ->name('novedades.listarNovedadesPorArea')->middleware('can:gestionar-personal');

    Route::get('/novedades/historico', [NovedadesController::class, 'vistaHistorico'])
        ->name('novedades.historico')->middleware('can:gestionar-personal');

    Route::get('/novedades/historicoNovedades', [NovedadesController::class, 'listarHistoricoNovedades'])
        ->name('novedades.historicoNovedades')->middleware('can:gestionar-personal');

    Route::get('/novedades/listarMisNovedades', [NovedadesController::class, 'listarMisNovedades'])
        ->name('novedades.listarMisNovedades');

    Route::get(
        '/personal/info/{legajo}',
        [PersonalController::class, 'infoMinimaEmpleado']
    )->name('personal.info')->middleware('legajo');

    Route::get('/novedades/{codigo}', [NovedadesController::class, 'verNovedad'])
        ->whereNumber('codigo');

    Route::post('/novedades/alta-novedad', [NovedadesController::class, 'altaNuevaNovedad'])->middleware('can:administrar');

    Route::post(
        '/novedades/subir-comprobante',
        [NovedadesController::class, 'subirComprobante']
    )->name('novedades.subirComprobante')->middleware(['can:gestionar-personal', 'legajo:novedad,id_nxe']);

    Route::get(
        '/novedades/{id}/comprobantes',
        [NovedadesController::class, 'listarComprobantes']
    )->middleware('legajo:novedad,id');

    Route::get(
        '/comprobantes/{id}/ver',
        [NovedadesController::class, 'verComprobante']
    )->middleware('legajo:comprobante,id');

    Route::get('/novedades/selector', [NovedadesController::class, 'listarNovedadesSelector']);

    Route::get('/novedades/lista', [NovedadesController::class, 'listar']);

    Route::post('/novedades/registrar-masivo', [NovedadesController::class, 'registrarNovedadMasiva'])->middleware('can:gestionar-personal');

    Route::get('/novedades/verDetalleRegistroNovedad/{idRegistro}', [NovedadesController::class, 'verDetalleRegistroNovedad'])->middleware('legajo:novedad,idRegistro');

    Route::post('/novedades/anular', [NovedadesController::class, 'anular'])
        ->name('novedades.anular')->middleware(['can:gestionar-personal', 'legajo:novedad,idRegistro']);

    Route::post('/novedades/actualizar', [NovedadesController::class, 'actualizar'])
        ->name('novedades.actualizar')->middleware(['can:gestionar-personal', 'legajo:novedad,idRegistro']);

    Route::get('/novedades/misNovedades', [NovedadesController::class, 'misNovedades'])
        ->name('novedades.misNovedades');

    Route::post('/novedades/liquidarNovedades', [NovedadesController::class, 'liquidarNovedades'])->middleware('can:administrar');

    Route::post('/novedades/crear', [NovedadesController::class, 'crearNuevoConceptoNovedad'])
        ->name('novedades.crearNuevoConceptoNovedad')->middleware('can:administrar');

    Route::post('/novedades/editar', [NovedadesController::class, 'editarConceptoNovedad'])
        ->name('novedades.editarConceptoNovedad')->middleware('can:administrar');

    Route::post('/registrarPrestamo', [NovedadesController::class, 'registrarPrestamo'])->middleware('can:administrar');

    Route::get('/personal/exportarListaColab', [PersonalController::class, 'exportarListaColabDatatable'])->name('exportarListaColab')->middleware('can:gestionar-personal');

    //SELECTORES
    Route::get('/obtenerAreasSelector', [PersonalController::class, 'obtenerAreasSelector']);
    Route::get('/obtenerTiposContrato', [PersonalController::class, 'obtenerTiposContrato']);
    Route::get('/obtenerServiciosPersonal', [PersonalController::class, 'obtenerServiciosPersonal']);

    //cronograma
    Route::get('/calendario/colaboradores-area', [CalendarioServController::class, 'listarColaboradoresArea'])->middleware('can:calendario-servicios');
    Route::post('/calendario/guardar', [CalendarioServController::class, 'guardarEvento'])->middleware('can:calendario-servicios');
    Route::get('/calendario/eventos/{idArea}', [CalendarioServController::class, 'obtenerEventos'])->middleware('can:calendario-servicios');
    Route::post('/eventos/modificar', [CalendarioServController::class, 'modificarEvento'])->middleware('can:calendario-servicios');
    Route::post('/calendario/reporte/exportar', [CalendarioServController::class, 'exportarReporte'])->middleware('can:calendario-servicios');
    Route::post('/calendario/editarEvento', [CalendarioServController::class, 'editarEvento'])->middleware('can:calendario-servicios');
    Route::post('/calendario/eliminarEvento', [CalendarioServController::class, 'eliminarEvento'])->middleware('can:calendario-servicios');

    //dashboard
    Route::get('/dashboard/novedades-por-tipo', [DashboardController::class, 'novedadesPorTipo'])->middleware('can:administrar');
    Route::get('/dashboard/colaboradores-activos', [DashboardController::class, 'colaboradoresActivos'])->middleware('can:administrar');
    Route::get('/dashboard/colaboradores-baja', [DashboardController::class, 'colaboradoresBaja'])->middleware('can:administrar');
    Route::get('/dashboard/novedades-historicos', [DashboardController::class, 'historicoNovedades'])->middleware('can:administrar');
    Route::get('/dashboard/novedades-mes-actual', [DashboardController::class, 'novedadesMesActual'])->middleware('can:administrar');
    Route::get('/dashboard/novedades-mas-frec', [DashboardController::class, 'novedadesMasFrecuente'])->middleware('can:administrar');
    Route::get('/dashboard/novedades-menos-frec', [DashboardController::class, 'novedadesMenosFrecuente'])->middleware('can:administrar');
    Route::get('/dashboard/area-mas-novedades', [DashboardController::class, 'areaMasNovedades'])->middleware('can:administrar');
    Route::get('/dashboard/area-menos-novedades', [DashboardController::class, 'areaMenosNovedades'])->middleware('can:administrar');
    Route::get('/dashboard/novedades-por-area', [DashboardController::class, 'novedadesPorArea'])->middleware('can:administrar');
    Route::get('/dashboard/novedades-por-mes', [DashboardController::class, 'novedadesPorMes'])->middleware('can:administrar');
    Route::get('/dashboard/top-empleados-novedades', [DashboardController::class, 'topEmpleadosNovedades'])->middleware('can:administrar');
    Route::get('/dashboard/historico-colaboradores', [DashboardController::class, 'historicoColaboradores'])->middleware('can:administrar');
    Route::get('/dashboard/tasa-rotacional', [DashboardController::class, 'tasaRotacional'])->middleware('can:administrar');
    Route::get('/dashboard/totalAdelantosSueldos', [DashboardController::class, 'totalAdelantosSueldos'])->middleware('can:administrar');
    Route::get('/dashboard/adelantosPorMes', [DashboardController::class, 'adelantosPorMes'])->middleware('can:administrar');

    //API GEO
    Route::get('/geo/localidades', [GeoController::class, 'buscarLocalidades']);

    //solicitudes
    Route::post('/solicitudes/registrar', [PersonalController::class, 'registrarSolicitud'])
        ->name('solicitudes.registrar')->middleware('legajo');

    Route::get('/personal/listarSolicitudes', [PersonalController::class, 'listarSolicitudes'])
        ->name('personal.listarSolicitudes');

    Route::get('/solicitudes/exportar-excel', [PersonalController::class, 'exportarSolicitudesExcel'])
        ->name('solicitudes.exportarExcel')->middleware('can:administrar');

    Route::post('/personal/aprobarSolicitud', [PersonalController::class, 'aprobarSolicitud'])
        ->name('personal.aprobarSolicitud')->middleware('can:administrar');

    Route::post('/personal/rechazarSolicitud', [PersonalController::class, 'rechazarSolicitud'])
        ->name('personal.rechazarSolicitud')->middleware('can:administrar');

    Route::post('/personal/anularSolicitud', [PersonalController::class, 'anularSolicitud'])
        ->name('personal.anularSolicitud')->middleware('can:administrar');

    Route::post('/personal/depositarAdelantos', [PersonalController::class, 'depositarAdelantos'])->middleware('can:administrar');

    //tickets
    Route::post('/tickets/registrar', [TicketController::class, 'registrar'])
        ->name('tickets.registrar');

    Route::get('/tickets/lista', [TicketController::class, 'listar'])
        ->name('tickets.lista');

    Route::post('/tickets/resolver', [TicketController::class, 'resolver'])
        ->name('tickets.resolver')->middleware('can:administrar');

    Route::get('/tickets/verChat', [TicketController::class, 'verChat']);

    Route::post('/tickets/responder', [TicketController::class, 'responderTicket']);

    //marcación de asistencia
    Route::get('/asistencia/tarja', [PersonalController::class, 'controlTarjas'])->name('controlTarjas');
    Route::post('/asistencia/ingreso', [PersonalController::class, 'enviarIngresoAsistencia']);
    Route::post('/asistencia/egreso', [PersonalController::class, 'enviarEgresoAsistencia']);

    //PARÁMETROS GENERALES
    Route::get('/ajustes/parametrización', [ParametrosController::class, 'configParametrosGenerales'])->name('parametrizacionesGenerales')->middleware('can:administrar');
    Route::get('/configAreasView', [ParametrosController::class, 'configAreasView'])->name('configAreasView')->middleware('can:administrar');
    Route::get('/configCategoriasView', [ParametrosController::class, 'configCategoriasView'])->name('configCategoriasView')->middleware('can:administrar');
    Route::get('/configRegimenesView', [ParametrosController::class, 'configRegimenesView'])->name('configRegimenesView')->middleware('can:administrar');

    Route::get('/servicios/listar', [ParametrosController::class, 'listarServiciosColab']);

    Route::post('/areas/crear', [ParametrosController::class, 'crearArea'])->middleware('can:administrar');
    Route::get('/parametrizacion/verArea', [ParametrosController::class, 'verDetalleArea']);
    Route::post('/parametrizacion/editarArea', [ParametrosController::class, 'editarArea'])->middleware('can:administrar');
    Route::delete('/areas/{id}', [ParametrosController::class, 'eliminarArea'])->middleware('can:administrar');
    Route::post('/areas/actualizarCampo', [ParametrosController::class, 'actualizarCampoArea'])->middleware('can:administrar');

    Route::post('/categorias/crear', [ParametrosController::class, 'crearCategoria'])->middleware('can:administrar');
    Route::put('/categorias/{id}/campo', [ParametrosController::class, 'actualizarCampoCategoria'])->middleware('can:administrar');

    Route::post('/servicios/crear', [ParametrosController::class, 'crearServicio'])->middleware('can:administrar');
    Route::get('/parametrizacion/verServicio', [ParametrosController::class, 'verDetalleServicio']);
    Route::put('/servicios/{id}/campo', [ParametrosController::class, 'actualizarCampoServicio'])->middleware('can:administrar');
    Route::delete('/servicio/{id}', [ParametrosController::class, 'eliminarServicio'])->middleware('can:administrar');

    Route::get('/parametros/listarRegimenesColab', [ParametrosController::class, 'listarRegimenesColab']);
    Route::post('/parametros/crearRegimen', [ParametrosController::class, 'crearRegimen'])->middleware('can:administrar');
    Route::put('/parametros/editarRegimen', [ParametrosController::class, 'editarRegimen'])->middleware('can:administrar');
    Route::put('/parametros/editarHorasRegimen', [ParametrosController::class, 'editarHorasRegimen'])->middleware('can:administrar');
    Route::post('/parametros/activarRegimen', [ParametrosController::class, 'activarRegimen'])->middleware('can:administrar');

    Route::get('/turnos/por-area/{id}', [ParametrosController::class, 'listarTurnosxArea']);
    Route::post('/turnos/crear', [ParametrosController::class, 'crearTurno'])->middleware('can:administrar');
    Route::put('/turnos/{id}/campo', [ParametrosController::class, 'actualizarCampoTurno'])->middleware('can:administrar');

    Route::get('/funcionesAdicionales/por-area/{id}', [ParametrosController::class, 'listarFuncionesAdicxArea']);
    Route::post('/funciones-adicionales/crear', [ParametrosController::class, 'crearFuncionAdicional'])->middleware('can:administrar');
    Route::put('/funcionesAdicionales/{id}/campo', [ParametrosController::class, 'actualizarCampoFuncionAdicional'])->middleware('can:administrar');

    Route::put('/novedades/{id}/campo', [ParametrosController::class, 'editarCampoConcepto'])->middleware('can:administrar');

    Route::put('/obras-sociales/{id}/campo', [ParametrosController::class, 'editarCamposObrasSociales'])->middleware('can:administrar');

    Route::get('/contratos/obtenerTiposContratos', [ParametrosController::class, 'obtenerTiposContratos']);
    Route::get('/contratos/obtenerTiposContratosActivos', [ParametrosController::class, 'obtenerTiposContratosActivos']);
    Route::post('/contratos/registrarNuevoTipoContrato', [ParametrosController::class, 'registrarNuevoTipoContrato'])->middleware('can:administrar');
    Route::put('/contratos/editarNombreTipoContrato', [ParametrosController::class, 'editarNombreTipoContrato'])->middleware('can:administrar');
    Route::put('/contratos/editarEstadoTipoContrato', [ParametrosController::class, 'editarEstadoTipoContrato'])->middleware('can:administrar');

    Route::get('/puestos/configPuestosView', [ParametrosController::class, 'configPuestosView'])->name('configPuestosView')->middleware('can:administrar');
    Route::get('/puestos/obtenerTodosPuestos', [ParametrosController::class, 'obtenerTodosPuestos'])->middleware('can:administrar');
    Route::post('/puestos/guardarPuesto', [ParametrosController::class, 'guardarPuesto'])->middleware('can:administrar');
    Route::post('/puestos/actualizarCampoPuesto', [ParametrosController::class, 'actualizarCampoPuesto'])->middleware('can:administrar');

    Route::get('/personal/listarPuestosLegajo/{id_personal}', [PersonalController::class, 'listarPuestosLegajo'])->name('personal.listarPuestosLegajo')->middleware(['can:gestionar-personal', 'legajo:personal,id_personal']);
    Route::post('/personal/agregarPuestoTramo',         [PersonalController::class, 'agregarPuestoTramo'])->name('personal.agregarPuestoTramo')->middleware(['can:gestionar-personal', 'legajo:tramo,id_tramo']);
    Route::post('/personal/actualizarCampoPuestoTramo', [PersonalController::class, 'actualizarCampoPuestoTramo'])->name('personal.actualizarCampoPuestoTramo')->middleware(['can:gestionar-personal', 'legajo:puesto,id']);
    Route::post('/personal/cerrarPuestoTramo',          [PersonalController::class, 'cerrarPuestoTramo'])->name('personal.cerrarPuestoTramo')->middleware(['can:gestionar-personal', 'legajo:puesto,id']);
    Route::post('/personal/quitarPuestoTramo',          [PersonalController::class, 'quitarPuestoTramo'])->name('personal.quitarPuestoTramo')->middleware(['can:gestionar-personal', 'legajo:puesto,id']);

    //CRONOGRAMAS DE TRABAJO
    Route::get('/cronogramaTrabajo', [CronogramaController::class, 'viewCronograma'])->name('cronogramaTrabajo')->middleware('can:administrar');
    Route::get('/cronogramaAreas', [CronogramaController::class, 'viewCronogramaAreas'])->name('viewCronogramaAreas')->middleware('can:administrar');

    // CT FERIADOS
    Route::patch('/actualizarCaracterCronoFeriado', [CronogramaController::class, 'actualizarCaracterCronoFeriado'])->name('actualizarCaracterCronoFeriado')->middleware('can:administrar');
    Route::patch('/actualizarVerificadoCronoFeriado', [CronogramaController::class, 'actualizarVerificadoCronoFeriado'])->name('actualizarVerificadoCronoFeriado')->middleware('can:administrar');

    //CT PERIODOS
    Route::get('/listarCronoPeriodo', [CronogramaController::class, 'listarCronoPeriodo'])->name('listarCronoPeriodo')->middleware('can:administrar');
    Route::post('/abrirCronoPeriodo', [CronogramaController::class, 'abrirCronoPeriodo'])->name('abrirCronoPeriodo')->middleware('can:administrar');
    Route::post('/abrirAnnioCronoPeriodo', [CronogramaController::class, 'abrirAnnioPeriodo'])->name('abrirAnnioCronoPeriodo')->middleware('can:administrar');
    Route::patch('/cronoPeriodo/{periodo}/visible', [CronogramaController::class, 'toggleVisible'])->name('toggleVisible')->middleware('can:administrar');
    Route::delete('/cronoPeriodo/{periodo}', [CronogramaController::class, 'eliminar'])->name('eliminar')->middleware('can:administrar');
    Route::get('/listarCronoPeriodosVisibles', [CronogramaController::class, 'listarCronoPeriodosVisibles'])->name('listarCronoPeriodosVisibles')->middleware('can:administrar');

    // CT GRILLA / PUESTOS
    Route::get('/listarCronoGrilla', [CronogramaController::class, 'listarCronoGrilla'])->name('listarCronoGrilla')->middleware('can:administrar');
    Route::post('/crearCronoPuesto', [CronogramaController::class, 'crearCronoPuesto'])->name('crearCronoPuesto')->middleware('can:administrar');
    Route::patch('/ajustarCantidadCronoPuesto', [CronogramaController::class, 'ajustarCantidadCronoPuesto'])->name('ajustarCantidadCronoPuesto')->middleware('can:administrar');
    Route::patch('/ajustarDotacionCronoPuesto', [CronogramaController::class, 'ajustarDotacionCronoPuesto'])->name('ajustarDotacionCronoPuesto')->middleware('can:administrar');
    Route::delete('/eliminarCronoPuesto', [CronogramaController::class, 'eliminarCronoPuesto'])->name('eliminarCronoPuesto')->middleware('can:administrar');

    // CT AREAS/SERVICIOS/TURNOS (Cronogramas)
    Route::get('/listarCronoAreasActivas', [CronogramaController::class, 'listarCronoAreasActivas'])->name('listarCronoAreasActivas')->middleware('can:administrar');
    Route::get('/listarCronoServiciosActivos/{idArea}', [CronogramaController::class, 'listarCronoServiciosActivos'])->name('listarCronoServiciosActivos')->middleware('can:administrar');
    Route::get('/listarCronoTurnosActivos/{idArea}', [CronogramaController::class, 'listarCronoTurnosActivos'])->name('listarCronoTurnosActivos')->middleware('can:administrar');

    // CT PICKER PERSONAS
    Route::get('/buscarCronoEmpleados', [CronogramaController::class, 'buscarCronoEmpleados'])->name('buscarCronoEmpleados')->middleware('can:administrar');
    Route::post('/asignarCronoSlot', [CronogramaController::class, 'asignarCronoSlot'])->name('asignarCronoSlot')->middleware('can:administrar');
    Route::post('/quitarCronoSlot', [CronogramaController::class, 'quitarCronoSlot'])->name('quitarCronoSlot')->middleware('can:administrar');

    // CT CELDA NOVEDAD
    Route::get('/listarCronoNovedadesActivas', [CronogramaController::class, 'listarCronoNovedadesActivas'])->name('listarCronoNovedadesActivas')->middleware('can:administrar');
    Route::get('/listarCronoAsignacionesDia', [CronogramaController::class, 'listarCronoAsignacionesDia'])->name('listarCronoAsignacionesDia')->middleware('can:administrar');
    Route::patch('/actualizarCronoCeldaNovedad', [CronogramaController::class, 'actualizarCronoCeldaNovedad'])->name('actualizarCronoCeldaNovedad')->middleware('can:administrar');

    // CT FUNCIONES DIA
    Route::get('/listarCronoFuncionesActivas/{idArea}', [CronogramaController::class, 'listarCronoFuncionesActivas'])->name('listarCronoFuncionesActivas')->middleware('can:administrar');
    Route::get('/listarCronoSlotFuncionesDia', [CronogramaController::class, 'listarCronoSlotFuncionesDia'])->name('listarCronoSlotFuncionesDia')->middleware('can:administrar');
    Route::patch('/actualizarCronoSlotFuncionDia', [CronogramaController::class, 'actualizarCronoSlotFuncionDia'])->name('actualizarCronoSlotFuncionDia')->middleware('can:administrar');

    // CT PINCEL
    Route::post('/pintarCronoSlotRango', [CronogramaController::class, 'pintarCronoSlotRango'])->name('pintarCronoSlotRango')->middleware('can:administrar');

    // CT COPIAR MES ANTERIOR
    Route::post('/copiarCronoMesAnterior', [CronogramaController::class, 'copiarCronoMesAnterior'])->name('copiarCronoMesAnterior')->middleware('can:administrar');

    // CT CONFLICTOS
    Route::get('/listarCronoConflictos', [CronogramaController::class, 'listarCronoConflictos'])->name('listarCronoConflictos')->middleware('can:administrar');

    //ZKTECO RELOJ
    Route::get('/zkteco', [ZktecoController::class, 'index'])->name('zkteco')->middleware('can:marcaciones');
    Route::get('/zkteco/marcaciones', [ZktecoController::class, 'marcaciones'])->name('zkteco.marcaciones')->middleware('can:marcaciones');
    Route::get('/zkteco/probar-conexion', [ZktecoController::class, 'probarConexion'])->middleware('can:marcaciones');
    Route::get('/zkteco/probar-lectura', [ZktecoController::class, 'probarLectura'])->middleware('can:marcaciones');
    Route::get('/zkteco/diagnostico', [ZktecoController::class, 'diagnostico'])->middleware('can:marcaciones');
    Route::get('/zkteco/probar-usuarios', [ZktecoController::class, 'probarUsuarios'])->middleware('can:marcaciones');
    Route::get('/zkteco/sincronizar', [ZktecoController::class, 'sincronizar'])->middleware('can:marcaciones');
    Route::post('/zkteco/sincronizar', [ZktecoController::class, 'sincronizar'])->name('zkteco.sincronizar')->middleware('can:marcaciones');
    Route::get('zkteco/marcaciones/exportar', [ZktecoController::class, 'exportarTarja'])->name('marcaciones.exportar')->middleware('can:marcaciones');

    //MEDICOS
    Route::get('/medicos', [MedicosController::class, 'medicosView'])->name('medicos')->middleware('can:marcaciones');
    Route::get('/medicos/obtenerMedicos', [MedicosController::class, 'obtenerListaMedicos'])->middleware('can:marcaciones');
    Route::get('/medicos/obtenerLegajo/{idMedico}', [MedicosController::class, 'obtenerLegajoMedico'])->middleware('can:marcaciones');
    Route::get('/medicos/obtenerServicios', [MedicosController::class, 'obtenerServiciosMedicos'])->middleware('can:marcaciones');
    Route::put('/medicos/registrarNuevoMedico', [MedicosController::class, 'registrarNuevoMedico'])->middleware('can:marcaciones');
    Route::post(
        '/medicos/editarMedico',
        [MedicosController::class, 'editarMedico']
    )->name('rrhh.medicos.editar')->middleware('can:marcaciones');

    //DESCRIPTIVOS
    Route::prefix('descriptivos')->name('descriptivos.')->group(function () {
        Route::get('/index', [DescriptivosController::class, 'index'])->name('index');
        Route::get('/miDescriptivo', [DescriptivosController::class, 'miDescriptivo'])->name('miDescriptivo');
        Route::get('/estadisticas', [DescriptivosController::class, 'estadisticas'])->name('estadisticas')->middleware('can:gestionar-personal');
        Route::get('/estadisticas/listar', [DescriptivosController::class, 'listarTablero'])->name('tablero.listar')->middleware('can:gestionar-personal');
        Route::post('/estadisticas/exportar', [DescriptivosController::class, 'exportarTablero'])->name('tablero.exportar')->middleware('can:gestionar-personal');
        Route::get('/obtenerDescriptivos', [DescriptivosController::class, 'obtenerDescriptivos']);
        Route::get('/verDetalleDescriptivo', [DescriptivosController::class, 'verDetalleDescriptivo']);
        Route::post('/altaDescriptivo', [DescriptivosController::class, 'altaDescriptivo'])->middleware('can:administrar');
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
    Route::get('/verVotaciones', [VotacionesController::class, 'verVotaciones'])->name('votaciones.verVotaciones')->middleware('can:ver-votaciones');
    Route::get('/obtenerRespuestas', [VotacionesController::class, 'obtenerRespuestas'])->name('votaciones.obtenerRespuestas')->middleware('can:ver-votaciones');
    Route::get('/mejores3xGrupo', [VotacionesController::class, 'mejores3xGrupo'])->name('votaciones.mejores3xGrupo')->middleware('can:ver-votaciones');
    Route::get('/listarAsistencias', [VotacionesController::class, 'listarAsistencias'])->name('votaciones.listarAsistencias')->middleware('can:ver-votaciones');
    Route::get('/votaciones/resultadosxGrupo', [VotacionesController::class, 'obtenerResultadosxGrupo'])->name('rrhh.resultadosxGrupo')->middleware('can:ver-votaciones');
    Route::get('/eventos/exportarConfirmacionesExcel', [VotacionesController::class, 'exportarConfirmacionesExcel'])->name('eventos.exportarConfirmacionesExcel')->middleware('can:ver-votaciones');
});

Route::middleware(['dashboard.publico'])->group(function () {
    Route::get('/guiaInterna/{token}', [PersonalController::class, 'flyerPublico'])->name('flyerPublico');
    Route::get('/votacionEntrePares/{token}', [VotacionesController::class, 'index'])->name('votacionEntrePares.index');
    Route::get('/obtenerColaboradoresxGrupo/{token}', [VotacionesController::class, 'obtenerColaboradoresxGrupo'])->name('votacionEntrePares.obtenerColaboradoresxGrupo');
    Route::post('/votaciones/validarDni/{token}', [VotacionesController::class, 'validarDniVotacion'])->middleware('throttle:10,1')->name('votaciones.validarDni');
    Route::post('/votaciones/emitirVoto/{token}', [VotacionesController::class, 'emitirVoto'])->middleware('throttle:10,1')->name('votaciones.emitirVoto');
});
