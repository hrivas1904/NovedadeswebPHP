<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Core\LoginController;
use App\Http\Controllers\Core\HomeController;
use App\Http\Controllers\Core\PushController;
use App\Http\Controllers\Core\AlertasController;
use App\Http\Controllers\Core\NotificacionController;
use App\Http\Controllers\Core\LogController;

//loggeo (únicas rutas públicas)
Route::get('/', [LoginController::class, 'showLogin'])->name('login');
Route::post('/ingresar', [LoginController::class, 'login'])->middleware('throttle:ingreso')->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

//autogestión con legajo + DNI: se prende o apaga con AUTOGESTION_USUARIOS en el .env
Route::get('/forgotPassword', [HomeController::class, 'forgotPassword'])->name('forgotPassword');
Route::get('/usuario', [HomeController::class, 'crearUsuario'])->name('usuario');
Route::post('/usuario/guardar', [HomeController::class, 'guardar'])->middleware('throttle:5,1')->name('usuario.guardar');
Route::post('/restaurarPassword', [HomeController::class, 'restaurarPassword'])->middleware('throttle:5,1')->name('restaurarPassword');

Route::middleware('auth')->group(function () {

    Route::get('/index', [HomeController::class, 'index'])->name('index');
    Route::post('/push/subscribe', [PushController::class, 'subscribe']);

    //alertas
    Route::get('/alertas/listar', [AlertasController::class, 'listar']);
    Route::get('/alertas/listarTodasAlertas', [AlertasController::class, 'listarTodasAlertas']);
    Route::post('/alertas/leida', [AlertasController::class, 'marcarLeida']);
    Route::post('/alertas/marcarLeidaMasivo', [AlertasController::class, 'marcarLeidaMasivo']);
    Route::post('/alertas/limpiar', [AlertasController::class, 'limpiarTodas']);
    Route::post('/avisos/enviar', [AlertasController::class, 'enviar'])->name('avisos.enviar');

    //mensajes y eventos: lectura
    Route::get('/notificaciones/panel', [NotificacionController::class, 'verPanelNotificaciones'])->name('notificaciones.panel');
    Route::get('/notificaciones/lista', [NotificacionController::class, 'listarNotificaciones'])->name('notificaciones.lista');
    Route::get('/notificaciones/ver/{id}', [NotificacionController::class, 'verNotificacion'])->name('notificaciones.ver');
    Route::get('/feriados/lista', [NotificacionController::class, 'obtenerFeriados']);
    Route::get('/eventosProgramados/lista', [NotificacionController::class, 'obtenerEventosProgramados']);
    Route::get('/eventosProgramados/verDetalle/{idEvento}', [NotificacionController::class, 'verDetalleEventoProgramado']);

    //mensajes y eventos: publicación
    Route::middleware('can:publicar-avisos')->group(function () {
        Route::post('/notificaciones/publicar', [NotificacionController::class, 'registrarNotificacion']);
        Route::post('/notificaciones/borrar', [NotificacionController::class, 'eliminarNotificacion']);
        Route::post('/notificaciones/editar', [NotificacionController::class, 'editarNotificacion'])->name('notificaciones.editar');
        Route::post('/calendario/agendarEvento', [NotificacionController::class, 'agendarEvento']);
        Route::post('/eventosProgramados/editar', [NotificacionController::class, 'editarEventoProgramado']);
        Route::post('/eventosProgramados/eliminar', [NotificacionController::class, 'eliminarEventoProgramado']);
    });

    // CT FERIADOS
    Route::patch('/actualizarCaracterCronoFeriado', [NotificacionController::class, 'actualizarCaracterCronoFeriado'])->name('actualizarCaracterCronoFeriado');
    Route::patch('/actualizarVerificadoCronoFeriado', [NotificacionController::class, 'actualizarVerificadoCronoFeriado'])->name('actualizarVerificadoCronoFeriado');

    //cumpleannios
    Route::get('/cumpleannios', [HomeController::class, 'listarCumpleannios'])->name('home.cumpleannios');

    //log transacciones
    Route::middleware('can:administrar')->group(function () {
        Route::get('/log/vista', [LogController::class, 'logTransactView'])->name('logTransactView');
        Route::get('/log/listarLogTransaccional', [LogController::class, 'listarLogTransact'])->name('listarLogTransact');
    });
});
