<?php

use App\Modules\Calidad\Controllers\AccreditationController;
use App\Modules\Calidad\Controllers\CalidadController;
use App\Modules\Calidad\Controllers\IndicatorController;
use App\Modules\Calidad\Controllers\IndicatorReportController;
use App\Modules\Calidad\Controllers\ProcessMapController;
use Illuminate\Support\Facades\Route;

Route::prefix('calidad')
    ->name('calidad.')
    ->group(function () {
        Route::get('/', [CalidadController::class, 'index'])->name('index');

        Route::middleware(['auth', 'verified'])->group(function () {
            Route::get('/home', [CalidadController::class, 'home'])->name('home');

            // Mapa de procesos: una ruta por marco. La ruta anterior redirige a Calidad UNT.
            Route::get('/mapa-procesos', [CalidadController::class, 'legacyProcessMap'])->name('process-map');
            Route::get('/mapa-procesos/correspondencias', [ProcessMapController::class, 'crosswalk'])->name('process-map.crosswalk');
            Route::get('/mapa-procesos/unt/procesos/{proceso}', [ProcessMapController::class, 'process'])->whereNumber('proceso')->name('process-map.process');
            Route::get('/mapa-procesos/{marco}', [ProcessMapController::class, 'show'])->whereIn('marco', ['unt', 'icacit', 'sineace'])->name('process-map.show');

            // Indicadores: una ruta por marco de origen. La ruta anterior redirige a Calidad UNT.
            Route::get('/indicadores', [CalidadController::class, 'legacyIndicators'])->name('indicators');
            Route::middleware('role:'.implode('|', IndicatorReportController::ROLES))->group(function () {
                Route::get('/indicadores/informes/construir', [IndicatorReportController::class, 'index'])->name('indicators.reports.builder');
                Route::post('/indicadores/informes/construir', [IndicatorReportController::class, 'preview'])->name('indicators.reports.preview');
                Route::post('/indicadores/informes/pdf', [IndicatorReportController::class, 'export'])->middleware('throttle:12,1')->name('indicators.reports.pdf');
            });
            Route::get('/indicadores/detalle/{indicador}', [IndicatorController::class, 'show'])->whereNumber('indicador')->name('indicators.show');
            Route::post('/indicadores/detalle/{indicador}/mediciones', [IndicatorController::class, 'storeMeasurement'])->whereNumber('indicador')->name('indicators.measurements.store');
            Route::post('/mediciones/{medicion}/validacion', [IndicatorController::class, 'validateMeasurement'])->whereNumber('medicion')->name('measurements.validate');
            Route::get('/indicadores/{marco}', [IndicatorController::class, 'index'])->whereIn('marco', ['unt', 'icacit', 'sineace', 'extras'])->name('indicators.framework');

            // Acreditación: requisitos, evidencias, brechas y mejora continua.
            Route::prefix('acreditacion')->group(function () {
                Route::get('/requisitos', [AccreditationController::class, 'requirements'])->name('requirements');
                Route::get('/requisitos/{requisito}', [AccreditationController::class, 'requirement'])->whereNumber('requisito')->name('requirements.show');
                Route::post('/requisitos/{requisito}/evaluaciones', [AccreditationController::class, 'evaluate'])->whereNumber('requisito')->name('requirements.evaluate');
                Route::post('/requisitos/{requisito}/vinculos-indicador', [AccreditationController::class, 'proposeIndicatorLink'])->whereNumber('requisito')->name('requirements.indicator-links.store');
                Route::post('/vinculos-indicador/{vinculo}/revision', [AccreditationController::class, 'reviewIndicatorLink'])->whereNumber('vinculo')->name('indicator-links.review');
                Route::post('/requisitos/{requisito}/vinculos-evidencia', [AccreditationController::class, 'proposeEvidenceLink'])->whereNumber('requisito')->name('requirements.evidence-links.store');
                Route::post('/vinculos-evidencia/{vinculo}/revision', [AccreditationController::class, 'reviewEvidenceLink'])->whereNumber('vinculo')->name('evidence-links.review');

                Route::get('/evidencias', [AccreditationController::class, 'evidences'])->name('evidences');
                Route::post('/evidencias', [AccreditationController::class, 'storeEvidence'])->name('evidences.store');
                Route::get('/evidencias/{evidencia}/descargar', [AccreditationController::class, 'downloadEvidence'])->whereNumber('evidencia')->name('evidences.download');
                Route::post('/evidencias/{evidencia}/validacion', [AccreditationController::class, 'validateEvidence'])->whereNumber('evidencia')->name('evidences.validate');

                Route::get('/brechas', [AccreditationController::class, 'gaps'])->name('gaps');
            });
            Route::get('/mejora-continua', [AccreditationController::class, 'improvements'])->name('improvements');

            Route::get('/documentos', [CalidadController::class, 'documents'])->name('documents');
            Route::get('/crear', [CalidadController::class, 'create'])->name('create');
            Route::post('/', [CalidadController::class, 'store'])->name('store');
        });
    });
