<?php

use App\Http\Middleware\VerificarRol;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Core\LoginController;
use App\Http\Controllers\Core\HomeController;
use App\Http\Controllers\Core\PushController;
use App\Http\Controllers\Core\AlertasController;
use App\Http\Controllers\Core\NotificacionController;
use App\Http\Controllers\Core\LogController;
use App\Http\Controllers\RRHH\PersonalController;
use Illuminate\Console\View\Components\Alert;

//loggeo
Route::get('/', [LoginController::class, 'showLogin'])->name('login');
Route::post('/ingresar', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/forgotPassword', [HomeController::class, 'forgotPassword'])->name('forgotPassword');

Route::post('/push/subscribe', [PushController::class, 'subscribe'])->middleware('auth');

Route::get('/usuario', [HomeController::class, 'crearUsuario'])->name('usuario');
Route::post('/usuario/guardar', [HomeController::class, 'guardar'])->name('usuario.guardar');
Route::get('/index', [HomeController::class, 'index'])->middleware('auth')->name('index');
Route::post('/restaurarPassword', [HomeController::class, 'restaurarPassword'])->name('restaurarPassword');

//alertas
Route::get('/alertas/listar', [AlertasController::class, 'listar'])->middleware('auth');
Route::get('/alertas/listarTodasAlertas', [AlertasController::class, 'listarTodasAlertas'])->middleware('auth');
Route::post('/alertas/leida', [AlertasController::class, 'marcarLeida'])->middleware('auth');
Route::post('/alertas/marcarLeidaMasivo', [AlertasController::class, 'marcarLeidaMasivo'])->middleware('auth');
Route::post('/alertas/limpiar', [AlertasController::class, 'limpiarTodas'])->middleware('auth');
Route::post('/avisos/enviar', [AlertasController::class, 'enviar'])->name('avisos.enviar')->middleware('auth')->middleware(VerificarRol::CALIDAD);

//mensajes
Route::get('/notificaciones/panel', [NotificacionController::class, 'verPanelNotificaciones'])->name('notificaciones.panel')->middleware('auth');
Route::post('/notificaciones/publicar', [NotificacionController::class, 'registrarNotificacion'])->middleware(['auth', VerificarRol::CALIDAD]);
Route::get('/notificaciones/lista', [NotificacionController::class, 'listarNotificaciones'])->name('notificaciones.lista')->middleware('auth');
Route::post('/notificaciones/borrar', [NotificacionController::class, 'eliminarNotificacion'])->middleware(['auth', VerificarRol::CALIDAD]);
Route::post('/notificaciones/editar', [NotificacionController::class, 'editarNotificacion'])->middleware(['auth', VerificarRol::CALIDAD]);
Route::get('/notificaciones/ver/{id}', [NotificacionController::class, 'verNotificacion'])->name('notificaciones.ver')->middleware('auth');
Route::post('/notificaciones/editar', [NotificacionController::class, 'editarNotificacion'])->name('notificaciones.editar')->middleware(['auth', VerificarRol::CALIDAD]);
Route::get('/feriados/lista', [NotificacionController::class, 'obtenerFeriados'])->middleware('auth');
Route::get('/eventosProgramados/lista', [NotificacionController::class, 'obtenerEventosProgramados'])->middleware('auth');
Route::post('/calendario/agendarEvento', [NotificacionController::class, 'agendarEvento'])->middleware(['auth', VerificarRol::CALIDAD]);
Route::get('/eventosProgramados/verDetalle/{idEvento}', [NotificacionController::class, 'verDetalleEventoProgramado'])->middleware(['auth', VerificarRol::CALIDAD]);
Route::post('/eventosProgramados/editar', [NotificacionController::class, 'editarEventoProgramado'])->middleware(['auth', VerificarRol::CALIDAD]);
Route::post('/eventosProgramados/eliminar', [NotificacionController::class, 'eliminarEventoProgramado'])->middleware(['auth', VerificarRol::CALIDAD]); // CT FERIADOS
Route::patch('/actualizarCaracterCronoFeriado', [NotificacionController::class, 'actualizarCaracterCronoFeriado'])->name('actualizarCaracterCronoFeriado')->middleware(['auth', VerificarRol::ADMIN]);
Route::patch('/actualizarVerificadoCronoFeriado', [NotificacionController::class, 'actualizarVerificadoCronoFeriado'])->name('actualizarVerificadoCronoFeriado')->middleware(['auth', VerificarRol::ADMIN]);

//cumpleannios
Route::get('/cumpleannios', [HomeController::class, 'listarCumpleannios'])->name('home.cumpleannios')->middleware('auth');

//log transacciones
Route::get('/log/vista', [LogController::class, 'logTransactView'])->name('logTransactView')->middleware(['auth', VerificarRol::ADMIN]);
Route::get('/log/listarLogTransaccional', [LogController::class, 'listarLogTransact'])->name('listarLogTransact')->middleware(['auth', VerificarRol::ADMIN]);
