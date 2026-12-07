<?php

use App\Modules\GestionMatriculas\Controllers\BitacoraController;
use App\Modules\GestionMatriculas\Controllers\CasoController;
use App\Modules\GestionMatriculas\Controllers\MatriculaController;
use App\Modules\GestionMatriculas\Controllers\NotasAlumnoController;
use App\Modules\GestionMatriculas\Controllers\NotasDireccionController;
use App\Modules\GestionMatriculas\Controllers\NotasProfesorController;
use App\Modules\GestionMatriculas\Controllers\PanelController;
use App\Modules\GestionMatriculas\Controllers\ReporteController;
use Illuminate\Support\Facades\Route;

Route::prefix('gestion-matriculas')
    ->name('gestion-matriculas.')
    ->group(function () {
        Route::get('/', [MatriculaController::class, 'webIndex'])->name('index');

        Route::middleware(['auth', 'verified'])->group(function () {
            Route::get('/entrada', [PanelController::class, 'entrada'])->name('entrada');

            // Director y secretaría: seguimiento de la matrícula no regular.
            Route::middleware('role:director_escuela|secretaria')->prefix('coordinacion')->name('coordinacion.')->group(function () {
                Route::get('/', [PanelController::class, 'coordinacion'])->name('index');

                Route::get('/casos', [CasoController::class, 'index'])->name('casos');
                Route::post('/casos', [CasoController::class, 'store'])->name('casos.store');
                Route::post('/casos/detectar', [CasoController::class, 'detectar'])->name('casos.detectar');
                Route::patch('/casos/{caso}', [CasoController::class, 'update'])->whereNumber('caso')->name('casos.update');
                Route::delete('/casos/{caso}', [CasoController::class, 'destroy'])->whereNumber('caso')->name('casos.destroy');

                Route::get('/bitacora/{codigo?}', [BitacoraController::class, 'show'])->where('codigo', '[0-9]{6,12}')->name('bitacora');
                Route::post('/bitacora/{codigo}/entradas', [BitacoraController::class, 'store'])->where('codigo', '[0-9]{6,12}')->name('bitacora.store');
                Route::delete('/bitacora/entradas/{entrada}', [BitacoraController::class, 'destroy'])->whereNumber('entrada')->name('bitacora.destroy');
                Route::post('/alertas/{clave}/descartar', [BitacoraController::class, 'descartarAlerta'])->name('alertas.descartar');

                Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes');
                Route::get('/reportes/exportar/{formato}', [ReporteController::class, 'exportar'])->whereIn('formato', ['pdf', 'excel'])->name('reportes.exportar');
            });

            // Solo la dirección consulta las notas de todos y reabre actas.
            Route::middleware('role:director_escuela')->prefix('coordinacion')->name('coordinacion.')->group(function () {
                Route::get('/notas', [NotasDireccionController::class, 'index'])->name('notas');
                Route::post('/notas/secciones/{seccion}/reabrir', [NotasDireccionController::class, 'reabrir'])->whereNumber('seccion')->name('notas.reabrir');
            });

            Route::middleware('role:profesor')->prefix('profesor')->name('profesor.')->group(function () {
                Route::get('/secciones', [NotasProfesorController::class, 'secciones'])->name('secciones');
                Route::get('/secciones/{seccion}', [NotasProfesorController::class, 'seccion'])->whereNumber('seccion')->name('seccion');
                Route::post('/secciones/{seccion}/componentes', [NotasProfesorController::class, 'componentes'])->whereNumber('seccion')->name('componentes');
                Route::put('/secciones/{seccion}/notas', [NotasProfesorController::class, 'guardar'])->whereNumber('seccion')->name('guardar');
                Route::post('/secciones/{seccion}/cerrar', [NotasProfesorController::class, 'cerrar'])->whereNumber('seccion')->name('cerrar');
            });

            Route::get('/alumno/notas', [NotasAlumnoController::class, 'index'])->middleware('role:alumno')->name('alumno.notas');
        });
    });
