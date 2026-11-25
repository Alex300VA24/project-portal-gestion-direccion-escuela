<?php

use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\AlumnoNotaController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectorNotaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfesorController;
use App\Http\Controllers\ProfesorNotaController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SecretariaController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

/* ---------- Autenticación ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    /* ---------- Gestión de matrícula (módulo existente): Director y Secretaría ---------- */
    Route::middleware('role:director,secretaria')->group(function () {
        Route::get('/alumnos', [StudentController::class, 'index'])->name('alumnos');
        Route::post('/alumnos', [StudentController::class, 'store'])->name('alumnos.store');
        Route::patch('/casos/{id}', [StudentController::class, 'update'])->whereNumber('id')->name('casos.update');
        Route::delete('/casos/{id}', [StudentController::class, 'destroy'])->whereNumber('id')->name('casos.destroy');

        Route::get('/bitacora/{codigo?}', [BitacoraController::class, 'show'])->name('bitacora');
        Route::post('/bitacora/{codigo}/entradas', [BitacoraController::class, 'store'])->name('bitacora.store');
        Route::delete('/bitacora/entradas/{id}', [BitacoraController::class, 'destroy'])->whereNumber('id')->name('bitacora.destroy');

        Route::get('/reportes', [ReportController::class, 'index'])->name('reportes');
        Route::get('/reportes/exportar/{formato}', [ReportController::class, 'export'])->whereIn('formato', ['pdf', 'excel'])->name('reportes.export');

        Route::get('/api/buscar', [ApiController::class, 'buscar'])->name('api.buscar');
        Route::post('/api/alertas/{key}/descartar', [ApiController::class, 'descartar'])->name('api.alertas.descartar');
    });

    /* ---------- Director ---------- */
    Route::middleware('role:director')->group(function () {
        Route::get('/director', [DashboardController::class, 'index'])->name('inicio');
        Route::get('/director/notas', [DirectorNotaController::class, 'index'])->name('director.notas');

        Route::get('/configuracion', [SettingsController::class, 'index'])->name('configuracion');
        Route::put('/configuracion', [SettingsController::class, 'update'])->name('configuracion.update');
        Route::post('/configuracion/restablecer', [SettingsController::class, 'reset'])->name('configuracion.reset');
    });

    /* ---------- Secretaría ---------- */
    Route::get('/secretaria', [SecretariaController::class, 'index'])->middleware('role:secretaria')->name('secretaria.dashboard');

    /* ---------- Profesor ---------- */
    Route::middleware('role:profesor')->prefix('profesor')->group(function () {
        Route::get('/', [ProfesorController::class, 'index'])->name('profesor.dashboard');
        Route::get('/notas', [ProfesorNotaController::class, 'index'])->name('profesor.notas.index');
        Route::patch('/notas/{nota}', [ProfesorNotaController::class, 'update'])->whereNumber('nota')->name('profesor.notas.update');
    });

    /* ---------- Alumno ---------- */
    Route::middleware('role:alumno')->prefix('alumno')->group(function () {
        Route::get('/', [AlumnoController::class, 'index'])->name('alumno.dashboard');
        Route::get('/notas', [AlumnoNotaController::class, 'index'])->name('alumno.notas.index');
        Route::post('/notas', [AlumnoNotaController::class, 'store'])->name('alumno.notas.store');
        Route::get('/notas/{nota}/editar', [AlumnoNotaController::class, 'edit'])->whereNumber('nota')->name('alumno.notas.edit');
        Route::put('/notas/{nota}', [AlumnoNotaController::class, 'update'])->whereNumber('nota')->name('alumno.notas.update');
        Route::delete('/notas/{nota}', [AlumnoNotaController::class, 'destroy'])->whereNumber('nota')->name('alumno.notas.destroy');
    });
});
