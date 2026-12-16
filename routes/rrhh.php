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
use App\Http\Middleware\VerificarRol;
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
        ->name('dashboard')->middleware(VerificarRol::ADMIN);

    Route::get('/nomina', [PersonalController::class, 'nominaPersonal'])
        ->name('nominaPersonal')->middleware(VerificarRol::COORD);

    Route::get('/nominaPersonalBaja', [PersonalController::class, 'nominaPersonalBaja'])
        ->name('nominaPersonalBaja')->middleware(VerificarRol::ADMIN);

    Route::get('/registroAsistencia', [PersonalController::class, 'registroAsistencia'])
        ->name('registroAsistencia')->middleware(VerificarRol::ADMIN);

    Route::get('/controlAsistencia', [PersonalController::class, 'controlAsistencia'])
        ->name('controlAsistencia')->middleware(VerificarRol::ADMIN);

    Route::get('/configuraciones', [PersonalController::class, 'configuraciones'])
        ->name('configuraciones')->middleware(VerificarRol::ADMIN);

    Route::get('/administrarUsuarios', [PersonalController::class, 'administrarUsuarios'])
        ->name('administrarUsuarios')->middleware(VerificarRol::ADMIN);

    Route::get('/solicitudes', [PersonalController::class, 'solicitudes'])
        ->name('personal.solicitudes');


    Route::get('/registroNovedades', [NovedadesController::class, 'registroNovedades'])
        ->name('registroNovedades')->middleware(VerificarRol::ADMIN);

    Route::get('/controlNovedades', [NovedadesController::class, 'controlNovedades'])
        ->name('controlNovedades')->middleware(VerificarRol::COORD);

    Route::get(
        '/novedades/exportarExcel',
        [NovedadesController::class, 'exportarExcel']
    )->name('novedades.exportarExcel')->middleware(VerificarRol::COORD);

    Route::get(
        '/novedades/exportarExcelHist',
        [NovedadesController::class, 'exportarExcelHist']
    )->name('novedades.exportarExcelHist')->middleware(VerificarRol::COORD);

    Route::get('/configNovedades', [NovedadesController::class, 'configNovedades'])
        ->name('configNovedades')->middleware(VerificarRol::ADMIN);

    Route::get('/ayuda', [HomeController::class, 'ayuda'])
        ->name('ayuda');

    Route::get('/calendario-servicios', [CalendarioServController::class, 'calendarioServicios'])
        ->name('calendarioServicios')->middleware(VerificarRol::L2);

    Route::get('/calendario/verDetalleEvento', [CalendarioServController::class, 'verDetalleEvento'])
        ->name('calendario.verDetalleEvento')->middleware(VerificarRol::L2);

    //RUTAS DE SP PERSONAL
    Route::get('/home/dashboardDiario', [HomeController::class, 'cargarDashboardDiario'])->middleware(VerificarRol::ADMIN);

    Route::get('/home/misOperaciones', [HomeController::class, 'cargarMisOperaciones']);

    Route::get('/areas/lista', [PersonalController::class, 'listarAreas'])
        ->name('areas.lista')->middleware(VerificarRol::COORD);

    Route::get('/categorias-empleados/lista', [PersonalController::class, 'listarCategorias'])
        ->name('categorias.lista')->middleware(VerificarRol::COORD);

    Route::get('/convenios/lista', [PersonalController::class, 'listarTipoConvenio'])
        ->name('convenios.lista')->middleware(VerificarRol::COORD);

    Route::get('/regimenes/lista', [PersonalController::class, 'listarRegimenes'])
        ->name('regimenes.lista')->middleware(VerificarRol::ADMIN);

    Route::get('/estados/lista', [PersonalController::class, 'listarEstados'])
        ->name('estados.lista')->middleware(VerificarRol::ADMIN);

    Route::get('/roles-empleados/por-categoria/{id}', [PersonalController::class, 'listarRolesXCategoria'])
        ->name('roles.lista')->middleware(VerificarRol::COORD);

    Route::get('/obra-social/lista', [PersonalController::class, 'listarObraSocial'])
        ->name('obraSocial.lista');

    // dentro del grupo /rrhh (rrhh.)
    Route::post('/personal/alta', [PersonalController::class, 'guardarAltaPersonal'])->name('guardarAltaPersonal')->middleware(VerificarRol::ADMIN);
    Route::get("/personal/obtenerPuestoTrabajoActivos", [PersonalController::class, "obtenerPuestoTrabajoActivos"])->middleware(VerificarRol::COORD);
    Route::get("/personal/obtenerCategoriasActivas", [PersonalController::class, "obtenerCategoriasActivas"])->middleware(VerificarRol::COORD);
    Route::get("/personal/obtenerRegimenesActivos", [PersonalController::class, "obtenerRegimenesActivos"])->middleware(VerificarRol::COORD);
    Route::post('/personal/actualizarCampoLegajo', [PersonalController::class, 'actualizarCampoLegajo'])->name('actualizarCampoLegajo')->middleware(VerificarRol::COORD);

    Route::get('/personal/exportarListaColabDatatable', [PersonalController::class, 'exportarListaColabDatatable'])->middleware(VerificarRol::COORD);

    Route::get('/personal/exportarListaColabBajaDatatable', [PersonalController::class, 'exportarListaColabBajaDatatable'])->middleware(VerificarRol::ADMIN);

    Route::get('/personal/listar', [PersonalController::class, 'listar'])->middleware(VerificarRol::ADMIN);

    Route::get('/personal/obtenerPersonalDependencia', [PersonalController::class, 'obtenerPersonalDependencia'])->middleware(VerificarRol::COORD);
    Route::get('/personal/obtenerPersonalMonotributista', [PersonalController::class, 'obtenerPersonalMonotributista'])->middleware(VerificarRol::ADMIN);
    Route::get("/personal/monotributistasView", [PersonalController::class, 'monotributistasView'])->name('monotributistas')->middleware(VerificarRol::ADMIN);

    Route::get('/personal/listarCargaMasiva', [PersonalController::class, 'listarCargaMasiva'])
        ->name('personal.listarCargaMasiva')->middleware(VerificarRol::COORD);

    Route::get('/personal/listarPersonalBaja', [PersonalController::class, 'listarPersonalBaja'])
        ->name('personal.listarPersonalBaja')->middleware(VerificarRol::ADMIN);

    Route::get('/personal/verLegajo', [PersonalController::class, 'verLegajo'])->name('verLegajo')->middleware(VerificarRol::COORD);
    Route::get('/personal/verNovedadesLegajo', [PersonalController::class, 'verNovedadesLegajo'])->name('verNovedadesLegajo')->middleware([VerificarRol::COORD, 'legajo:legajo,p_legajo']);
    Route::get('/legajo/prestamos', [PersonalController::class, 'listarPrestamosLegajo'])->name('legajo.prestamos')->middleware([VerificarRol::COORD, 'legajo:legajo,legajo']);
    Route::get('/legajo/prestamos/cuotas', [PersonalController::class, 'listarCuotasPrestamo'])->name('legajo.prestamos.cuotas')->middleware([VerificarRol::COORD, 'legajo:legajo,legajo']);

    Route::post('/personal/guardarEdicionLegajo', [PersonalController::class, 'guardarEdicionLegajo'])->name('guardarEdicionLegajo')->middleware(VerificarRol::ADMIN);
    Route::post('/personal/asignarPuestoTramo', [PersonalController::class, 'asignarPuestoTramo'])->name('asignarPuestoTramo')->middleware(VerificarRol::ADMIN);

    Route::post('/descriptivos/cambiarEstadoDescriptivo', [DescriptivosController::class, 'cambiarEstadoDescriptivo'])
        ->name('cambiarEstadoDescriptivo')->middleware(VerificarRol::COORD);

    Route::get('/personal/listarFamiliares', [PersonalController::class, 'listarFamiliares'])->middleware('legajo:legajo,legajo');

    Route::get('/personal/editarFamiliares', [PersonalController::class, 'editarFamiliares'])->middleware('legajo:familiar,idHijo');

    Route::post('/personal/quitarFamiliares', [PersonalController::class, 'quitarFamiliares'])->middleware('legajo:familiar,idHijo');

    Route::post('/personal/agregarFamiliares', [PersonalController::class, 'agregarFamiliares'])->middleware('legajo:legajo,legajo');

    Route::post('/personal/baja/{legajo}', [PersonalController::class, 'bajaEmpleado'])
        ->name('personal.baja')->middleware(VerificarRol::ADMIN);

    Route::get('/personal/miLegajo', [PersonalController::class, 'miLegajo'])
        ->name('miLegajo');

    Route::get('/verMiLegajo', [PersonalController::class, 'verMiLegajo'])->middleware('auth');

    Route::post('/actualizarMiLegajo', [PersonalController::class, 'actualizarMiLegajo'])
        ->middleware('auth');

    Route::post('/mi-legajo/foto/actualizar', [PersonalController::class, 'actualizarFotoLegajo'])->name('miLegajo.actualizarFoto');

    Route::get('/mi-legajo/foto', [PersonalController::class, 'obtenerFotoLegajo']);

    Route::post('/personal/{legajo}/actualizar', [PersonalController::class, 'actualizarLegajoColaborador'])->middleware(VerificarRol::ADMIN);

    Route::get('/novedades/historial/{legajo}', [PersonalController::class, 'historialNovedades'])->middleware([VerificarRol::COORD, 'legajo:legajo,legajo']);

    Route::get('/novedades/historial/{legajo}', [PersonalController::class, 'historialNovedades'])->middleware([VerificarRol::COORD, 'legajo:legajo,legajo']);

    Route::get('/servicios-empleados/por-area/{id}', [PersonalController::class, 'listarServiciosxArea'])
        ->name('personal.servicios')->middleware(VerificarRol::COORD);

    Route::put('/personal/{legajo}', [PersonalController::class, 'update'])->middleware(VerificarRol::ADMIN);

    Route::get('/usuarios/listar', [PersonalController::class, 'listarUsuarios'])->middleware(VerificarRol::ADMIN);

    Route::post('/usuarios/crear', [PersonalController::class, 'crearUsuario'])->middleware(VerificarRol::ADMIN);

    Route::get('/usuarios/obtener/{legajo}', [PersonalController::class, 'obtener'])->middleware(VerificarRol::ADMIN);

    Route::post('/usuarios/actualizar', [PersonalController::class, 'actualizar'])->middleware(VerificarRol::ADMIN);

    Route::post('/usuarios/baja', [PersonalController::class, 'baja'])->middleware(VerificarRol::ADMIN);

    Route::get('/requerimientos-alimentarios', [PersonalController::class, 'listaRequerimientos']);

    Route::get('/personal/{legajo}/req-alimenticios', [PersonalController::class, 'obtenerReqAlimenticios'])->middleware('legajo:legajo,legajo');

    Route::post('/obra-social/crear', [PersonalController::class, 'registraNuevaOs'])
        ->name('obraSocial.registraNuevaOs')->middleware(VerificarRol::ADMIN);

    Route::get('/obra-social/administrarObraSociales', [PersonalController::class, 'administrarObraSociales'])
        ->name('obraSocial.administrarObraSociales')->middleware(VerificarRol::ADMIN);

    Route::get('/obra-social/{id}', [PersonalController::class, 'verObraSocial'])
        ->whereNumber('id')->middleware(VerificarRol::COORD);

    Route::post('/obra-social/editar', [PersonalController::class, 'editarObraSocial'])
        ->name('obraSocial.editar')->middleware(VerificarRol::ADMIN);

    Route::get('/personal/cuentasBancarias', [PersonalController::class, 'listarCuentasBancarias'])
        ->name('personal.cuentasBancarias')->middleware([VerificarRol::COORD, 'legajo:legajo,legajo']);

    Route::post('/cuentas/actualizar', [PersonalController::class, 'actualizarDatosCuentasBancarias'])->middleware(VerificarRol::ADMIN);

    Route::post('/cuentas/eliminar', [PersonalController::class, 'eliminarCuentaBancaria'])->middleware(VerificarRol::ADMIN);

    Route::post('/cuentas/crear', [PersonalController::class, 'crearCuentaBancaria'])->middleware(VerificarRol::ADMIN);

    Route::post('/cuentas/priorizar', [PersonalController::class, 'priorizarCuentaBancaria'])->middleware(VerificarRol::ADMIN);

    Route::post('/cambiarCondicionVinculo', [PersonalController::class, 'cambiarCondicionVinculo'])->name('cambiarCondicionVinculo')->middleware(VerificarRol::ADMIN);

    //RUTAS DE SP NOVEDADES

    Route::get('/novedades/lista', [NovedadesController::class, 'listarNovedades'])
        ->name('novedades.lista');

    Route::get('/novedades/listarConceptos', [NovedadesController::class, 'cargarTablaNovedades'])
        ->name('novedades.data')->middleware(VerificarRol::ADMIN);

    Route::post('/novedades/registrar', [NovedadesController::class, 'registrarNovedad'])->name('novedades.store')->middleware(VerificarRol::COORD);


    Route::get('/novedades/listarNovedadesPorArea', [NovedadesController::class, 'listarNovedadesPorArea'])
        ->name('novedades.listarNovedadesPorArea')->middleware(VerificarRol::COORD);

    Route::get('/novedades/historico', [NovedadesController::class, 'vistaHistorico'])
        ->name('novedades.historico')->middleware(VerificarRol::COORD);

    Route::get('/novedades/historicoNovedades', [NovedadesController::class, 'listarHistoricoNovedades'])
        ->name('novedades.historicoNovedades')->middleware(VerificarRol::COORD);

    Route::get('/novedades/listarMisNovedades', [NovedadesController::class, 'listarMisNovedades'])
        ->name('novedades.listarMisNovedades');

    Route::get(
        '/personal/info/{legajo}',
        [PersonalController::class, 'infoMinimaEmpleado']
    )->name('personal.info')->middleware('legajo:legajo,legajo');

    Route::get('/novedades/{codigo}', [NovedadesController::class, 'verNovedad'])
        ->whereNumber('codigo')->middleware(VerificarRol::COORD);

    Route::post('/novedades/alta-novedad', [NovedadesController::class, 'altaNuevaNovedad'])->middleware(VerificarRol::ADMIN);

    Route::post(
        '/novedades/subir-comprobante',
        [NovedadesController::class, 'subirComprobante']
    )->name('novedades.subirComprobante')->middleware(VerificarRol::COORD);

    Route::get(
        '/novedades/{id}/comprobantes',
        [NovedadesController::class, 'listarComprobantes']
    )->middleware([VerificarRol::COORD, 'legajo:novedad,id']);

    Route::get(
        '/comprobantes/{id}/ver',
        [NovedadesController::class, 'verComprobante']
    )->middleware([VerificarRol::COORD, 'legajo:comprobante,id']);

    Route::get('/novedades/selector', [NovedadesController::class, 'listarNovedadesSelector'])->middleware(VerificarRol::COORD);

    Route::get('/novedades/lista', [NovedadesController::class, 'listar']);

    Route::post('/novedades/registrar-masivo', [NovedadesController::class, 'registrarNovedadMasiva'])->middleware(VerificarRol::COORD);

    Route::get('/novedades/verDetalleRegistroNovedad/{idRegistro}', [NovedadesController::class, 'verDetalleRegistroNovedad'])->middleware('legajo:novedad,idRegistro');

    Route::post('/novedades/anular', [NovedadesController::class, 'anular'])
        ->name('novedades.anular')->middleware(VerificarRol::COORD);

    Route::post('/novedades/actualizar', [NovedadesController::class, 'actualizar'])
        ->name('novedades.actualizar')->middleware(VerificarRol::COORD);

    Route::get('/novedades/misNovedades', [NovedadesController::class, 'misNovedades'])
        ->name('novedades.misNovedades');

    Route::post('/novedades/liquidarNovedades', [NovedadesController::class, 'liquidarNovedades'])->middleware(VerificarRol::ADMIN);

    Route::post('/novedades/crear', [NovedadesController::class, 'crearNuevoConceptoNovedad'])
        ->name('novedades.crearNuevoConceptoNovedad')->middleware(VerificarRol::ADMIN);

    Route::post('/novedades/editar', [NovedadesController::class, 'editarConceptoNovedad'])
        ->name('novedades.editarConceptoNovedad')->middleware(VerificarRol::ADMIN);

    Route::post('/registrarPrestamo', [NovedadesController::class, 'registrarPrestamo'])->middleware(VerificarRol::ADMIN);

    Route::get('/personal/exportarListaColab', [PersonalController::class, 'exportarListaColabDatatable'])->name('exportarListaColab')->middleware(VerificarRol::COORD);

    //SELECTORES
    Route::get('/obtenerAreasSelector', [PersonalController::class, 'obtenerAreasSelector'])->middleware(VerificarRol::COORD);
    Route::get('/obtenerTiposContrato', [PersonalController::class, 'obtenerTiposContrato'])->middleware(VerificarRol::COORD);
    Route::get('/obtenerServiciosPersonal', [PersonalController::class, 'obtenerServiciosPersonal'])->middleware(VerificarRol::COORD);

    //cronograma
    Route::get('/calendario/colaboradores-area', [CalendarioServController::class, 'listarColaboradoresArea'])->middleware(VerificarRol::L2);
    Route::post('/calendario/guardar', [CalendarioServController::class, 'guardarEvento'])->middleware(VerificarRol::L2);
    Route::get('/calendario/eventos/{idArea}', [CalendarioServController::class, 'obtenerEventos'])->middleware(VerificarRol::L2);
    Route::post('/eventos/modificar', [CalendarioServController::class, 'modificarEvento'])->middleware(VerificarRol::L2);
    Route::post('/calendario/reporte/exportar', [CalendarioServController::class, 'exportarReporte'])->middleware(VerificarRol::L2);
    Route::post('/calendario/editarEvento', [CalendarioServController::class, 'editarEvento'])->middleware(VerificarRol::L2);
    Route::post('/calendario/eliminarEvento', [CalendarioServController::class, 'eliminarEvento'])->middleware(VerificarRol::L2);

    //dashboard
    Route::get('/dashboard/novedades-por-tipo', [DashboardController::class, 'novedadesPorTipo'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/colaboradores-activos', [DashboardController::class, 'colaboradoresActivos'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/colaboradores-baja', [DashboardController::class, 'colaboradoresBaja'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/novedades-historicos', [DashboardController::class, 'historicoNovedades'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/novedades-mes-actual', [DashboardController::class, 'novedadesMesActual'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/novedades-mas-frec', [DashboardController::class, 'novedadesMasFrecuente'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/novedades-menos-frec', [DashboardController::class, 'novedadesMenosFrecuente'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/area-mas-novedades', [DashboardController::class, 'areaMasNovedades'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/area-menos-novedades', [DashboardController::class, 'areaMenosNovedades'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/novedades-por-area', [DashboardController::class, 'novedadesPorArea'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/novedades-por-mes', [DashboardController::class, 'novedadesPorMes'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/top-empleados-novedades', [DashboardController::class, 'topEmpleadosNovedades'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/historico-colaboradores', [DashboardController::class, 'historicoColaboradores'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/tasa-rotacional', [DashboardController::class, 'tasaRotacional'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/totalAdelantosSueldos', [DashboardController::class, 'totalAdelantosSueldos'])->middleware(VerificarRol::ADMIN);
    Route::get('/dashboard/adelantosPorMes', [DashboardController::class, 'adelantosPorMes'])->middleware(VerificarRol::ADMIN);

    //API GEO
    Route::get('/geo/localidades', [GeoController::class, 'buscarLocalidades']);

    //solicitudes
    Route::post('/solicitudes/registrar', [PersonalController::class, 'registrarSolicitud'])
        ->name('solicitudes.registrar')->middleware('legajo:legajo,legajo');

    Route::get('/personal/listarSolicitudes', [PersonalController::class, 'listarSolicitudes'])
        ->name('personal.listarSolicitudes');

    Route::get('/solicitudes/exportar-excel', [PersonalController::class, 'exportarSolicitudesExcel'])
        ->name('solicitudes.exportarExcel')->middleware(VerificarRol::ADMIN);

    Route::post('/personal/aprobarSolicitud', [PersonalController::class, 'aprobarSolicitud'])
        ->name('personal.aprobarSolicitud')->middleware(VerificarRol::ADMIN);

    Route::post('/personal/rechazarSolicitud', [PersonalController::class, 'rechazarSolicitud'])
        ->name('personal.rechazarSolicitud')->middleware(VerificarRol::ADMIN);

    Route::post('/personal/anularSolicitud', [PersonalController::class, 'anularSolicitud'])
        ->name('personal.anularSolicitud')->middleware('legajo:solicitud,idSolicitud');

    Route::post('/personal/depositarAdelantos', [PersonalController::class, 'depositarAdelantos'])->middleware(VerificarRol::ADMIN);

    //tickets
    Route::post('/tickets/registrar', [TicketController::class, 'registrar'])
        ->name('tickets.registrar');

    Route::get('/tickets/lista', [TicketController::class, 'listar'])
        ->name('tickets.lista');

    Route::post('/tickets/resolver', [TicketController::class, 'resolver'])
        ->name('tickets.resolver')->middleware(VerificarRol::ADMIN);

    Route::get('/tickets/verChat', [TicketController::class, 'verChat']);

    Route::post('/tickets/responder', [TicketController::class, 'responderTicket']);

    //marcación de asistencia
    Route::get('/asistencia/tarja', [PersonalController::class, 'controlTarjas'])->name('controlTarjas')->middleware(VerificarRol::ADMIN);
    Route::post('/asistencia/ingreso', [PersonalController::class, 'enviarIngresoAsistencia'])->middleware(VerificarRol::ADMIN);
    Route::post('/asistencia/egreso', [PersonalController::class, 'enviarEgresoAsistencia'])->middleware(VerificarRol::ADMIN);

    //PARÁMETROS GENERALES
    Route::get('/ajustes/parametrización', [ParametrosController::class, 'configParametrosGenerales'])->name('parametrizacionesGenerales')->middleware(VerificarRol::ADMIN);
    Route::get('/configAreasView', [ParametrosController::class, 'configAreasView'])->name('configAreasView')->middleware(VerificarRol::ADMIN);
    Route::get('/configCategoriasView', [ParametrosController::class, 'configCategoriasView'])->name('configCategoriasView')->middleware(VerificarRol::ADMIN);
    Route::get('/configRegimenesView', [ParametrosController::class, 'configRegimenesView'])->name('configRegimenesView')->middleware(VerificarRol::ADMIN);

    Route::get('/servicios/listar', [ParametrosController::class, 'listarServiciosColab'])->middleware(VerificarRol::ADMIN);

    Route::post('/areas/crear', [ParametrosController::class, 'crearArea'])->middleware(VerificarRol::ADMIN);
    Route::get('/parametrizacion/verArea', [ParametrosController::class, 'verDetalleArea'])->middleware(VerificarRol::ADMIN);
    Route::post('/parametrizacion/editarArea', [ParametrosController::class, 'editarArea'])->middleware(VerificarRol::ADMIN);
    Route::delete('/areas/{id}', [ParametrosController::class, 'eliminarArea'])->middleware(VerificarRol::ADMIN);

    Route::post('/categorias/crear', [ParametrosController::class, 'crearCategoria'])->middleware(VerificarRol::ADMIN);
    Route::put('/categorias/{id}/campo', [ParametrosController::class, 'actualizarCampoCategoria'])->middleware(VerificarRol::ADMIN);

    Route::post('/servicios/crear', [ParametrosController::class, 'crearServicio'])->middleware(VerificarRol::ADMIN);
    Route::get('/parametrizacion/verServicio', [ParametrosController::class, 'verDetalleServicio'])->middleware(VerificarRol::ADMIN);
    Route::put('/servicios/{id}/campo', [ParametrosController::class, 'actualizarCampoServicio'])->middleware(VerificarRol::ADMIN);
    Route::delete('/servicio/{id}', [ParametrosController::class, 'eliminarServicio'])->middleware(VerificarRol::ADMIN);

    Route::get('/parametros/listarRegimenesColab', [ParametrosController::class, 'listarRegimenesColab'])->middleware(VerificarRol::ADMIN);
    Route::post('/parametros/crearRegimen', [ParametrosController::class, 'crearRegimen'])->middleware(VerificarRol::ADMIN);
    Route::put('/parametros/editarRegimen', [ParametrosController::class, 'editarRegimen'])->middleware(VerificarRol::ADMIN);
    Route::put('/parametros/editarHorasRegimen', [ParametrosController::class, 'editarHorasRegimen'])->middleware(VerificarRol::ADMIN);
    Route::post('/parametros/activarRegimen', [ParametrosController::class, 'activarRegimen'])->middleware(VerificarRol::ADMIN);

    Route::get('/turnos/por-area/{id}', [ParametrosController::class, 'listarTurnosxArea'])->middleware(VerificarRol::ADMIN);
    Route::post('/turnos/crear', [ParametrosController::class, 'crearTurno'])->middleware(VerificarRol::ADMIN);
    Route::put('/turnos/{id}/campo', [ParametrosController::class, 'actualizarCampoTurno'])->middleware(VerificarRol::ADMIN);

    Route::get('/funcionesAdicionales/por-area/{id}', [ParametrosController::class, 'listarFuncionesAdicxArea'])->middleware(VerificarRol::ADMIN);
    Route::post('/funciones-adicionales/crear', [ParametrosController::class, 'crearFuncionAdicional'])->middleware(VerificarRol::ADMIN);
    Route::put('/funcionesAdicionales/{id}/campo', [ParametrosController::class, 'actualizarCampoFuncionAdicional'])->middleware(VerificarRol::ADMIN);

    Route::put('/novedades/{id}/campo', [ParametrosController::class, 'editarCampoConcepto'])->middleware(VerificarRol::ADMIN);

    Route::put('/obras-sociales/{id}/campo', [ParametrosController::class, 'editarCamposObrasSociales'])->middleware(VerificarRol::ADMIN);

    Route::get('/contratos/obtenerTiposContratos', [ParametrosController::class, 'obtenerTiposContratos'])->middleware(VerificarRol::ADMIN);
    Route::get('/contratos/obtenerTiposContratosActivos', [ParametrosController::class, 'obtenerTiposContratosActivos'])->middleware(VerificarRol::ADMIN);
    Route::post('/contratos/registrarNuevoTipoContrato', [ParametrosController::class, 'registrarNuevoTipoContrato'])->middleware(VerificarRol::ADMIN);
    Route::put('/contratos/editarNombreTipoContrato', [ParametrosController::class, 'editarNombreTipoContrato'])->middleware(VerificarRol::ADMIN);
    Route::put('/contratos/editarEstadoTipoContrato', [ParametrosController::class, 'editarEstadoTipoContrato'])->middleware(VerificarRol::ADMIN);

    Route::get('/puestos/configPuestosView', [ParametrosController::class, 'configPuestosView'])->name('configPuestosView')->middleware(VerificarRol::ADMIN);
    Route::get('/puestos/obtenerTodosPuestos', [ParametrosController::class, 'obtenerTodosPuestos'])->middleware(VerificarRol::ADMIN);
    Route::post('/puestos/guardarPuesto', [ParametrosController::class, 'guardarPuesto'])->middleware(VerificarRol::ADMIN);
    Route::post('/puestos/actualizarCampoPuesto', [ParametrosController::class, 'actualizarCampoPuesto'])->middleware(VerificarRol::ADMIN);

    Route::get('/personal/listarPuestosLegajo/{id_personal}', [PersonalController::class, 'listarPuestosLegajo'])->name('personal.listarPuestosLegajo')->middleware(VerificarRol::COORD);
    Route::post('/personal/agregarPuestoTramo',         [PersonalController::class, 'agregarPuestoTramo'])->name('personal.agregarPuestoTramo')->middleware(VerificarRol::ADMIN);
    Route::post('/personal/actualizarCampoPuestoTramo', [PersonalController::class, 'actualizarCampoPuestoTramo'])->name('personal.actualizarCampoPuestoTramo')->middleware(VerificarRol::ADMIN);
    Route::post('/personal/cerrarPuestoTramo',          [PersonalController::class, 'cerrarPuestoTramo'])->name('personal.cerrarPuestoTramo')->middleware(VerificarRol::ADMIN);
    Route::post('/personal/quitarPuestoTramo',          [PersonalController::class, 'quitarPuestoTramo'])->name('personal.quitarPuestoTramo')->middleware(VerificarRol::ADMIN);

    // CRONOGRAMA DE TRABAJO (módulo nuevo, tablas CRONOG_ y SP_CRONOG_)
    Route::prefix('cronograma')->name('cronograma.')->middleware(VerificarRol::COORD)->controller(CronogramaNuevoController::class)->group(function () {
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
    Route::get('/cronogramaTrabajo', [CronogramaController::class, 'viewCronograma'])->name('cronogramaTrabajo')->middleware(VerificarRol::ADMIN);
    Route::get('/cronogramaAreas', [CronogramaController::class, 'viewCronogramaAreas'])->name('viewCronogramaAreas')->middleware(VerificarRol::ADMIN);

    // CT FERIADOS
    Route::patch('/actualizarCaracterCronoFeriado', [CronogramaController::class, 'actualizarCaracterCronoFeriado'])->name('actualizarCaracterCronoFeriado')->middleware(VerificarRol::ADMIN);
    Route::patch('/actualizarVerificadoCronoFeriado', [CronogramaController::class, 'actualizarVerificadoCronoFeriado'])->name('actualizarVerificadoCronoFeriado')->middleware(VerificarRol::ADMIN);

    //CT PERIODOS
    Route::get('/listarCronoPeriodo', [CronogramaController::class, 'listarCronoPeriodo'])->name('listarCronoPeriodo')->middleware(VerificarRol::ADMIN);
    Route::post('/abrirCronoPeriodo', [CronogramaController::class, 'abrirCronoPeriodo'])->name('abrirCronoPeriodo')->middleware(VerificarRol::ADMIN);
    Route::post('/abrirAnnioCronoPeriodo', [CronogramaController::class, 'abrirAnnioPeriodo'])->name('abrirAnnioCronoPeriodo')->middleware(VerificarRol::ADMIN);
    Route::patch('/cronoPeriodo/{periodo}/visible', [CronogramaController::class, 'toggleVisible'])->name('toggleVisible')->middleware(VerificarRol::ADMIN);
    Route::delete('/cronoPeriodo/{periodo}', [CronogramaController::class, 'eliminar'])->name('eliminar')->middleware(VerificarRol::ADMIN);
    Route::get('/listarCronoPeriodosVisibles', [CronogramaController::class, 'listarCronoPeriodosVisibles'])->name('listarCronoPeriodosVisibles')->middleware(VerificarRol::ADMIN);

    // CT GRILLA / PUESTOS
    Route::get('/listarCronoGrilla', [CronogramaController::class, 'listarCronoGrilla'])->name('listarCronoGrilla')->middleware(VerificarRol::ADMIN);
    Route::post('/crearCronoPuesto', [CronogramaController::class, 'crearCronoPuesto'])->name('crearCronoPuesto')->middleware(VerificarRol::ADMIN);
    Route::patch('/ajustarCantidadCronoPuesto', [CronogramaController::class, 'ajustarCantidadCronoPuesto'])->name('ajustarCantidadCronoPuesto')->middleware(VerificarRol::ADMIN);
    Route::patch('/ajustarDotacionCronoPuesto', [CronogramaController::class, 'ajustarDotacionCronoPuesto'])->name('ajustarDotacionCronoPuesto')->middleware(VerificarRol::ADMIN);
    Route::delete('/eliminarCronoPuesto', [CronogramaController::class, 'eliminarCronoPuesto'])->name('eliminarCronoPuesto')->middleware(VerificarRol::ADMIN);

    // CT AREAS/SERVICIOS/TURNOS (Cronogramas)
    Route::get('/listarCronoAreasActivas', [CronogramaController::class, 'listarCronoAreasActivas'])->name('listarCronoAreasActivas')->middleware(VerificarRol::ADMIN);
    Route::get('/listarCronoServiciosActivos/{idArea}', [CronogramaController::class, 'listarCronoServiciosActivos'])->name('listarCronoServiciosActivos')->middleware(VerificarRol::ADMIN);
    Route::get('/listarCronoTurnosActivos/{idArea}', [CronogramaController::class, 'listarCronoTurnosActivos'])->name('listarCronoTurnosActivos')->middleware(VerificarRol::ADMIN);

    // CT PICKER PERSONAS
    Route::get('/buscarCronoEmpleados', [CronogramaController::class, 'buscarCronoEmpleados'])->name('buscarCronoEmpleados')->middleware(VerificarRol::ADMIN);
    Route::post('/asignarCronoSlot', [CronogramaController::class, 'asignarCronoSlot'])->name('asignarCronoSlot')->middleware(VerificarRol::ADMIN);
    Route::post('/quitarCronoSlot', [CronogramaController::class, 'quitarCronoSlot'])->name('quitarCronoSlot')->middleware(VerificarRol::ADMIN);

    // CT CELDA NOVEDAD
    Route::get('/listarCronoNovedadesActivas', [CronogramaController::class, 'listarCronoNovedadesActivas'])->name('listarCronoNovedadesActivas')->middleware(VerificarRol::ADMIN);
    Route::get('/listarCronoAsignacionesDia', [CronogramaController::class, 'listarCronoAsignacionesDia'])->name('listarCronoAsignacionesDia')->middleware(VerificarRol::ADMIN);
    Route::patch('/actualizarCronoCeldaNovedad', [CronogramaController::class, 'actualizarCronoCeldaNovedad'])->name('actualizarCronoCeldaNovedad')->middleware(VerificarRol::ADMIN);

    // CT FUNCIONES DIA
    Route::get('/listarCronoFuncionesActivas/{idArea}', [CronogramaController::class, 'listarCronoFuncionesActivas'])->name('listarCronoFuncionesActivas')->middleware(VerificarRol::ADMIN);
    Route::get('/listarCronoSlotFuncionesDia', [CronogramaController::class, 'listarCronoSlotFuncionesDia'])->name('listarCronoSlotFuncionesDia')->middleware(VerificarRol::ADMIN);
    Route::patch('/actualizarCronoSlotFuncionDia', [CronogramaController::class, 'actualizarCronoSlotFuncionDia'])->name('actualizarCronoSlotFuncionDia')->middleware(VerificarRol::ADMIN);

    // CT PINCEL
    Route::post('/pintarCronoSlotRango', [CronogramaController::class, 'pintarCronoSlotRango'])->name('pintarCronoSlotRango')->middleware(VerificarRol::ADMIN);

    // CT COPIAR MES ANTERIOR
    Route::post('/copiarCronoMesAnterior', [CronogramaController::class, 'copiarCronoMesAnterior'])->name('copiarCronoMesAnterior')->middleware(VerificarRol::ADMIN);

    // CT CONFLICTOS
    Route::get('/listarCronoConflictos', [CronogramaController::class, 'listarCronoConflictos'])->name('listarCronoConflictos')->middleware(VerificarRol::ADMIN);

    //ZKTECO RELOJ
    Route::get('/zkteco', [ZktecoController::class, 'index'])->name('zkteco')->middleware(VerificarRol::ADMIN);
    Route::get('/zkteco/marcaciones', [ZktecoController::class, 'marcaciones'])->name('zkteco.marcaciones')->middleware(VerificarRol::ADMIN);
    Route::get('/zkteco/probar-conexion', [ZktecoController::class, 'probarConexion'])->middleware(VerificarRol::ADMIN);
    Route::get('/zkteco/probar-lectura', [ZktecoController::class, 'probarLectura'])->middleware(VerificarRol::ADMIN);
    Route::get('/zkteco/diagnostico', [ZktecoController::class, 'diagnostico'])->middleware(VerificarRol::ADMIN);
    Route::get('/zkteco/probar-usuarios', [ZktecoController::class, 'probarUsuarios'])->middleware(VerificarRol::ADMIN);
    Route::get('/zkteco/sincronizar', [ZktecoController::class, 'sincronizar'])->middleware(VerificarRol::ADMIN);
    Route::post('/zkteco/sincronizar', [ZktecoController::class, 'sincronizar'])->name('zkteco.sincronizar')->middleware(VerificarRol::ADMIN);
    Route::get('zkteco/marcaciones/exportar', [ZktecoController::class, 'exportarTarja'])->name('marcaciones.exportar')->middleware(VerificarRol::ADMIN);

    //MEDICOS
    Route::get('/medicos', [MedicosController::class, 'medicosView'])->name('medicos')->middleware(VerificarRol::ADMIN);
    Route::get('/medicos/obtenerMedicos', [MedicosController::class, 'obtenerListaMedicos'])->middleware(VerificarRol::ADMIN);
    Route::get('/medicos/obtenerLegajo/{idMedico}', [MedicosController::class, 'obtenerLegajoMedico'])->middleware(VerificarRol::ADMIN);
    Route::get('/medicos/obtenerServicios', [MedicosController::class, 'obtenerServiciosMedicos'])->middleware(VerificarRol::ADMIN);
    Route::put('/medicos/registrarNuevoMedico', [MedicosController::class, 'registrarNuevoMedico'])->middleware(VerificarRol::ADMIN);

    //DESCRIPTIVOS
    Route::prefix('descriptivos')->name('descriptivos.')->group(function () {
        Route::get('/index', [DescriptivosController::class, 'index'])->name('index')->middleware(VerificarRol::COORD);
        Route::get('/miDescriptivo', [DescriptivosController::class, 'miDescriptivo'])->name('miDescriptivo');
        Route::get('/obtenerDescriptivos', [DescriptivosController::class, 'obtenerDescriptivos'])->middleware(VerificarRol::COORD);
        Route::get('/verDetalleDescriptivo', [DescriptivosController::class, 'verDetalleDescriptivo'])->middleware(VerificarRol::COORD);
        Route::post('/altaDescriptivo', [DescriptivosController::class, 'altaDescriptivo'])->middleware(VerificarRol::ADMIN);
        Route::get('/mi-descriptivo/datos',    [DescriptivosController::class, 'verMiDescriptivo'])->name('verMiDescriptivo');
        Route::post('/mi-descriptivo/aceptar', [DescriptivosController::class, 'aceptarMiDescriptivo'])->name('aceptarMiDescriptivo');
        Route::post('/editarDescriptivo', [DescriptivosController::class, 'editarDescriptivo'])->name('editarDescriptivo')->middleware(VerificarRol::COORD);
        Route::post('/generarNuevaVersion', [DescriptivosController::class, 'generarNuevaVersionDescriptivo'])->middleware(VerificarRol::COORD);
        Route::post('/eliminar', [DescriptivosController::class, 'eliminarDescriptivo'])->middleware(VerificarRol::COORD);
        Route::get('/exportar', [DescriptivosController::class, 'exportarDescriptivos'])->middleware(VerificarRol::COORD);
        Route::get('/{id}/pdf', [DescriptivosController::class, 'exportarDescriptivoPdf'])->whereNumber('id')->middleware(VerificarRol::COORD);
    });

    // EVALUACIÓN DE DESEMPEÑO
    Route::prefix('edd')->name('edd.')->controller(EvaluacionesController::class)->group(function () {
        Route::get('/index', 'index')->name('index')->middleware(VerificarRol::COORD);
        Route::get('/misEvaluaciones', 'misEvaluaciones')->name('misEvaluaciones');
        Route::get('/formularioEvaluacion/{id}', 'formularioEvaluacion')->whereNumber('id')->name('formularioEvaluacion');
        Route::get('/misEvaluaciones/listar', 'listarMisEvaluaciones')->name('misEvaluaciones.listar');
        Route::get('/index/listar', 'listarPanel')->name('panel.listar')->middleware(VerificarRol::COORD);
        Route::get('/formularioEvaluacion/{id}/respuestas', 'obtenerRespuestas')->whereNumber('id')->name('respuestas');
        Route::post('/formularioEvaluacion/{id}/guardar', 'guardarBorrador')->whereNumber('id')->name('guardar');
        Route::post('/formularioEvaluacion/{id}/enviar', 'enviarEvaluacion')->whereNumber('id')->name('enviar');
        Route::post('/formularioEvaluacion/{id}/firmar', 'firmarEvaluacion')->whereNumber('id')->name('firmar');
        Route::post('/generar', 'generarPeriodo')->name('generar')->middleware(VerificarRol::ADMIN);
        Route::get('/{id}/candidatos', 'listarCandidatos')->whereNumber('id')->name('candidatos')->middleware(VerificarRol::ADMIN);
        Route::post('/{id}/evaluador', 'asignarEvaluador')->whereNumber('id')->name('asignarEvaluador')->middleware(VerificarRol::ADMIN);
    });

    //VOTACIONES
    Route::get('/verVotaciones', [VotacionesController::class, 'verVotaciones'])->name('votaciones.verVotaciones')->middleware(VerificarRol::CALIDAD);
    Route::get('/obtenerRespuestas', [VotacionesController::class, 'obtenerRespuestas'])->name('votaciones.obtenerRespuestas')->middleware(VerificarRol::CALIDAD);
    Route::get('/mejores3xGrupo', [VotacionesController::class, 'mejores3xGrupo'])->name('votaciones.mejores3xGrupo')->middleware(VerificarRol::CALIDAD);
    Route::get('/listarAsistencias', [VotacionesController::class, 'listarAsistencias'])->name('votaciones.listarAsistencias')->middleware(VerificarRol::CALIDAD);
    Route::get('/votaciones/resultadosxGrupo', [VotacionesController::class, 'obtenerResultadosxGrupo'])->name('rrhh.resultadosxGrupo')->middleware(VerificarRol::CALIDAD);
    Route::get('/eventos/exportarConfirmacionesExcel',[VotacionesController::class, 'exportarConfirmacionesExcel'])->name('eventos.exportarConfirmacionesExcel')->middleware(VerificarRol::CALIDAD);
});

Route::middleware(['dashboard.publico'])->group(function () {
    Route::get('/guiaInterna/{token}', [PersonalController::class, 'flyerPublico'])->name('flyerPublico');
    Route::get('/votacionEntrePares/{token}', [VotacionesController::class, 'index'])->name('votacionEntrePares.index');
    Route::get('/obtenerColaboradoresxGrupo/{token}', [VotacionesController::class, 'obtenerColaboradoresxGrupo'])->name('votacionEntrePares.obtenerColaboradoresxGrupo');
    Route::post('/votaciones/validarDni/{token}', [VotacionesController::class, 'validarDniVotacion'])->middleware('throttle:10,1')->name('votaciones.validarDni');
    Route::post('/votaciones/emitirVoto/{token}', [VotacionesController::class, 'emitirVoto'])->middleware('throttle:10,1')->name('votaciones.emitirVoto');
});
