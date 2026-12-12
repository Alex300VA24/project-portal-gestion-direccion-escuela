<?php

use App\Modules\Cotecu\Controllers\CotecuController;
use Illuminate\Support\Facades\Route;

Route::prefix('cotecu')
    ->name('cotecu.')
    ->middleware(['auth', 'permission:cotecu.view'])
    ->group(function () {
        Route::get('/', [CotecuController::class, 'index'])->name('index');

        Route::get('/mis-silabos', [CotecuController::class, 'misSilabos'])
            ->middleware('permission:cotecu.silabo.upload')->name('mis-silabos');

        // Subopción «Construir» del menú Mis sílabos: placeholder por ahora.
        Route::get('/mis-silabos/construir', [CotecuController::class, 'construirSilabos'])
            ->middleware('permission:cotecu.silabo.upload')->name('mis-silabos.construir');

        Route::post('/mis-silabos', [CotecuController::class, 'storeSilabo'])
            ->middleware('permission:cotecu.silabo.upload')->name('mis-silabos.store');

        Route::get('/mis-silabos/{silabo}/archivo', [CotecuController::class, 'archivoSilaboPropio'])
            ->middleware('permission:cotecu.silabo.upload')->name('mis-silabos.archivo');

        Route::get('/silabos', [CotecuController::class, 'silabos'])
            ->middleware('permission:cotecu.silabo.list')->name('silabos.index');

        Route::get('/silabos/{silabo}/archivo', [CotecuController::class, 'archivoSilabo'])
            ->middleware('permission:cotecu.silabo.list')->name('silabos.archivo');

        Route::get('/planes', [CotecuController::class, 'planes'])
            ->middleware('permission:cotecu.plan.list')->name('planes.index');

        // Subir plan desde la pantalla Planes curriculares: solo el
        // director de escuela (rol + permiso).
        Route::post('/planes', [CotecuController::class, 'storePlan'])
            ->middleware(['permission:cotecu.plan.upload', 'role:director_escuela'])->name('planes.store');

        // Auditoría del plan (Auditar): malla y competencias como
        // pestañas ?vista=; HTML en el disco privado, mallas/<año>.html.
        // Solo director de escuela y secretaría.
        Route::get('/planes/{registro}/auditar', [CotecuController::class, 'auditar'])
            ->middleware(['permission:cotecu.plan.list|cotecu.plan.upload', 'role:director_escuela|secretaria'])
            ->name('planes.auditar');

        // PDF de los planes: lo lee quien puede listar (o subir, por
        // si algún perfil sube sin plan.list).
        Route::get('/planes/{registro}/archivo', [CotecuController::class, 'archivoPlan'])
            ->middleware('permission:cotecu.plan.list|cotecu.plan.upload')->name('planes.archivo');

        // Sin permiso propio: la lista la ve todo el que entra al módulo
        // (cotecu.view) y el servicio filtra cada documento por su permiso.
        Route::get('/documentos-oficiales', [CotecuController::class, 'documentosOficiales'])
            ->name('documentos-oficiales');
    });
