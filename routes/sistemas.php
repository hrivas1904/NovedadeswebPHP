<?php

use App\Http\Controllers\Sistemas\CertificadosController;
use App\Http\Controllers\Sistemas\TraceoController;

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:acceder-sistemas'])->group(function () {
    Route::prefix('certificados')->name('certificados.')->group(function () {
        Route::get('/index', [CertificadosController::class, 'index'])->name('index');
        Route::get('/obtenerMonitoreoSSL', [CertificadosController::class, 'obtenerMonitoreoSSL']);
        Route::get('/verificarCertificado', [CertificadosController::class, 'verificarCertificado']);
    });
    Route::prefix('traceo')->name('traceo.')->group(function () {
        Route::get('/index', [TraceoController::class, 'index'])->name('index');
    });
});
