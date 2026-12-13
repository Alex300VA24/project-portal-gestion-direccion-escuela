<?php

use App\Modules\SeguimientoEstudiante\Controllers\AccesosController;
use App\Modules\SeguimientoEstudiante\Controllers\AgendaDocenteController;
use App\Modules\SeguimientoEstudiante\Controllers\AsignacionTutoriaController;
use App\Modules\SeguimientoEstudiante\Controllers\AvisoTutoriaController;
use App\Modules\SeguimientoEstudiante\Controllers\ConsejeriaController;
use App\Modules\SeguimientoEstudiante\Controllers\CorteSatController;
use App\Modules\SeguimientoEstudiante\Controllers\DirectorioController;
use App\Modules\SeguimientoEstudiante\Controllers\DocumentosNivelacionController;
use App\Modules\SeguimientoEstudiante\Controllers\InformesIndicadoresController;
use App\Modules\SeguimientoEstudiante\Controllers\NivelacionGestionController;
use App\Modules\SeguimientoEstudiante\Controllers\PlanGeneralTutoriaController;
use App\Modules\SeguimientoEstudiante\Controllers\PlanTutoriaController;
use App\Modules\SeguimientoEstudiante\Controllers\RecepcionSecretariaController;
use App\Modules\SeguimientoEstudiante\Controllers\SeguimientoEstudianteController;
use Illuminate\Support\Facades\Route;

Route::prefix('seguimiento-estudiante')
    ->name('seguimiento-estudiante.')
    ->middleware(['auth', 'can:seguimiento-estudiante.view'])
    ->group(function () {
        Route::middleware('can:seguimiento-estudiante.accesos.gestionar')->group(function () {
            Route::get('/accesos', [AccesosController::class, 'index'])->name('accesos.index');
            Route::post('/accesos', [AccesosController::class, 'guardar'])->name('accesos.guardar');
        });
        Route::get('/', [DirectorioController::class, 'index'])->name('index');
        Route::get('/expedientes/exportar', [DirectorioController::class, 'exportar'])
            ->name('directorio.exportar');
        Route::get('/avisos-de-tutoria', [AvisoTutoriaController::class, 'index'])->name('avisos.index');
        Route::post('/avisos-de-tutoria/{aviso}/leer', [AvisoTutoriaController::class, 'leer'])
            ->whereNumber('aviso')->name('avisos.leer');
        Route::middleware('can:seguimiento-estudiante.sat.gestionar')->group(function () {
            Route::get('/sat/{escuela}/{periodo}', [CorteSatController::class, 'mostrar'])->whereNumber(['escuela', 'periodo'])->name('sat.mostrar');
            Route::post('/sat/{escuela}/{periodo}', [CorteSatController::class, 'aprobar'])->whereNumber(['escuela', 'periodo'])->name('sat.aprobar');
            Route::post('/sat/{escuela}/{periodo}/alertas/{alerta}', [CorteSatController::class, 'resolver'])->whereNumber(['escuela', 'periodo', 'alerta'])->name('sat.resolver');
            Route::post('/sat/{escuela}/{periodo}/continuidad', [CorteSatController::class, 'evaluarContinuidad'])->whereNumber(['escuela', 'periodo'])->name('sat.continuidad');
            Route::post('/sat/{escuela}/{periodo}/continuidad/automatica', [CorteSatController::class, 'ejecutarContinuidadAutomatica'])->whereNumber(['escuela', 'periodo'])->name('sat.continuidad.automatica');
            Route::post('/sat/{escuela}/{periodo}/expediente/{estudiante}', [CorteSatController::class, 'gestionarExpediente'])->whereNumber(['escuela', 'periodo', 'estudiante'])->name('sat.expediente');
        });
        Route::middleware('can:seguimiento-estudiante.tutoria.asignar')->group(function () {
            Route::get('/asignaciones-de-tutoria', [AsignacionTutoriaController::class, 'index'])->name('asignaciones.index');
            Route::get('/asignaciones-de-tutoria/{escuela}/{periodo}', [AsignacionTutoriaController::class, 'mostrar'])
                ->whereNumber(['escuela', 'periodo'])->name('asignaciones.mostrar');
            Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}', [AsignacionTutoriaController::class, 'guardar'])
                ->whereNumber(['escuela', 'periodo'])->name('asignaciones.guardar');
            Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}/finalizar', [AsignacionTutoriaController::class, 'finalizar'])
                ->whereNumber(['escuela', 'periodo'])->name('asignaciones.finalizar');
            Route::get('/asignaciones-de-tutoria/{escuela}/{periodo}/tutores', [AsignacionTutoriaController::class, 'tutores'])
                ->whereNumber(['escuela', 'periodo'])->name('asignaciones.tutores');
            Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}/tutores', [AsignacionTutoriaController::class, 'habilitarTutor'])
                ->whereNumber(['escuela', 'periodo'])->name('asignaciones.tutores.guardar');
            Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}/configuracion', [AsignacionTutoriaController::class, 'configuracion'])
                ->whereNumber(['escuela', 'periodo'])->name('asignaciones.configuracion');
            Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}/automatica', [AsignacionTutoriaController::class, 'confirmarAutomatica'])
                ->whereNumber(['escuela', 'periodo'])->name('asignaciones.automatica.confirmar');
            Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}/casos/{caso}/canalizar', [AsignacionTutoriaController::class, 'canalizarCaso'])
                ->whereNumber(['escuela', 'periodo', 'caso'])->name('asignaciones.canalizar');
            Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}/cambios-tutor/{cambio}', [AsignacionTutoriaController::class, 'resolverCambioTutor'])
                ->whereNumber(['escuela', 'periodo', 'cambio'])->name('asignaciones.cambio-tutor.resolver');
            Route::middleware('can:seguimiento-estudiante.tutoria.causas.gestionar')->group(function () {
                Route::get('/asignaciones-de-tutoria/{escuela}/{periodo}/causas', [AsignacionTutoriaController::class, 'catalogo'])
                    ->whereNumber(['escuela', 'periodo'])->name('asignaciones.causas');
                Route::post('/asignaciones-de-tutoria/{escuela}/{periodo}/causas', [AsignacionTutoriaController::class, 'guardarCatalogo'])
                    ->whereNumber(['escuela', 'periodo'])->name('asignaciones.causas.guardar');
            });
        });
        Route::middleware('can:seguimiento-estudiante.secretaria.lotes')->group(function () {
            Route::get('/secretaria/lotes', [RecepcionSecretariaController::class, 'lotes'])->name('secretaria.lotes.index');
            Route::get('/secretaria/lotes/{lote}/{revision?}', [RecepcionSecretariaController::class, 'lotes'])
                ->whereNumber(['lote', 'revision'])->name('secretaria.lotes.mostrar');
            Route::get('/secretaria/lotes/{lote}/{revision}/original', [RecepcionSecretariaController::class, 'original'])
                ->whereNumber(['lote', 'revision'])->name('secretaria.lotes.original');
            Route::post('/secretaria/lotes', [RecepcionSecretariaController::class, 'guardarLote'])->name('secretaria.lotes.guardar');
            Route::post('/secretaria/lotes/{lote}/{revision}/confirmar', [RecepcionSecretariaController::class, 'confirmarLote'])
                ->whereNumber(['lote', 'revision'])->name('secretaria.lotes.confirmar');
            Route::post('/secretaria/lotes/{lote}/{revision}/reintentar', [RecepcionSecretariaController::class, 'reintentarLote'])
                ->whereNumber(['lote', 'revision'])->name('secretaria.lotes.reintentar');
        });
        Route::middleware('can:seguimiento-estudiante.secretaria.prevalidar')->group(function () {
            Route::get('/secretaria/plantillas/{tipo}', [RecepcionSecretariaController::class, 'plantilla'])
                ->whereIn('tipo', ['matriculas', 'notas', 'asistencia'])->name('secretaria.plantilla');
            Route::get('/secretaria/recepcion', [RecepcionSecretariaController::class, 'index'])->name('secretaria.recepcion');
            Route::post('/secretaria/recepcion', [RecepcionSecretariaController::class, 'prevalidar'])->name('secretaria.prevalidar');
        });
        Route::prefix('plan-general-de-tutoria')->name('plan-general.')->group(function () {
            Route::get('/', [PlanGeneralTutoriaController::class, 'index'])->name('index');
            Route::get('/{escuela}/{periodo}', [PlanGeneralTutoriaController::class, 'mostrar'])
                ->whereNumber(['escuela', 'periodo'])->name('mostrar');
            Route::get('/{escuela}/{periodo}/{documento}', [PlanGeneralTutoriaController::class, 'descargar'])
                ->whereNumber(['escuela', 'periodo'])->whereUuid('documento')->name('descargar');
            Route::middleware('can:seguimiento-estudiante.plan-general.publicar')->group(function () {
                Route::post('/{escuela}/{periodo}', [PlanGeneralTutoriaController::class, 'publicar'])
                    ->whereNumber(['escuela', 'periodo'])->name('publicar');
                Route::post('/{escuela}/{periodo}/{documento}/retirar', [PlanGeneralTutoriaController::class, 'retirar'])
                    ->whereNumber(['escuela', 'periodo'])->whereUuid('documento')->name('retirar');
            });
        });
        Route::middleware('can:seguimiento-estudiante.plan-tutoria.revisar')->group(function () {
            Route::get('/coordinacion/planes-de-tutoria', [PlanTutoriaController::class, 'coordinacion'])->name('planes.coordinacion');
            Route::get('/coordinacion/planes-de-tutoria/{escuela}/{periodo}', [PlanTutoriaController::class, 'presentados'])
                ->whereNumber(['escuela', 'periodo'])->name('planes.presentados');
            Route::post('/coordinacion/planes-de-tutoria/{escuela}/{periodo}/{autor}', [PlanTutoriaController::class, 'revisar'])
                ->whereNumber(['escuela', 'periodo', 'autor'])->name('planes.revisar');
        });
        Route::middleware(['can:seguimiento-estudiante.tutoria.view', 'can:seguimiento-estudiante.plan-tutoria.editar'])->group(function () {
            Route::get('/planes-de-tutoria', [PlanTutoriaController::class, 'index'])->name('planes.index');
            Route::get('/planes-de-tutoria/{escuela}/{periodo}', [PlanTutoriaController::class, 'mostrar'])
                ->whereNumber(['escuela', 'periodo'])->name('planes.mostrar');
            Route::post('/planes-de-tutoria/{escuela}/{periodo}', [PlanTutoriaController::class, 'guardar'])
                ->whereNumber(['escuela', 'periodo'])->name('planes.guardar');
        });
        Route::get('/nivelacion/docencia/agenda', [AgendaDocenteController::class, 'index'])
            ->middleware('can:seguimiento-estudiante.nivelacion.agenda-docente')->name('nivelacion.agenda-docente');
        Route::get('/mi-ingreso-y-nivelacion/{estudiante?}', [SeguimientoEstudianteController::class, 'ingresoNivelacion'])
            ->whereNumber('estudiante')->name('nivelacion.ingreso');
        Route::get('/mi-ingreso-y-nivelacion/{inscripcion}/resumen.pdf', [DocumentosNivelacionController::class, 'resumen'])
            ->whereNumber('inscripcion')->name('nivelacion.resumen');
        Route::get('/mi-ingreso-y-nivelacion/{inscripcion}/materiales/{archivo}', [DocumentosNivelacionController::class, 'material'])
            ->whereNumber(['inscripcion', 'archivo'])->name('nivelacion.material');
        Route::middleware('can:seguimiento-estudiante.nivelacion.documentos')->group(function () {
            Route::get('/nivelacion/documentos', [DocumentosNivelacionController::class, 'index'])->name('nivelacion.documentos');
            Route::get('/nivelacion/{programa}/{tipo}.pdf', [DocumentosNivelacionController::class, 'gestion'])
                ->whereNumber('programa')->whereIn('tipo', ['programa', 'informe'])->name('nivelacion.gestion');
            Route::post('/nivelacion/{programa}/materiales', [DocumentosNivelacionController::class, 'adjuntar'])
                ->whereNumber('programa')->middleware('can:seguimiento-estudiante.nivelacion.materiales.gestionar')
                ->name('nivelacion.adjuntar');
            Route::get('/nivelacion/{programa}/materiales/{archivo}', [DocumentosNivelacionController::class, 'materialEnGestion'])
                ->whereNumber(['programa', 'archivo'])->name('nivelacion.material-gestion');
            Route::post('/nivelacion/{programa}/materiales/{archivo}/visibilidad', [DocumentosNivelacionController::class, 'publicarMaterial'])
                ->whereNumber(['programa', 'archivo'])->middleware('can:seguimiento-estudiante.nivelacion.materiales.gestionar')
                ->name('nivelacion.visibilidad-material');
        });
        Route::prefix('nivelacion/gestion')->name('nivelacion.gestion.')->group(function () {
            Route::get('/', [NivelacionGestionController::class, 'index'])->name('index');
            Route::get('/{escuela}/{periodo}', [NivelacionGestionController::class, 'mostrar'])
                ->whereNumber(['escuela', 'periodo'])->name('mostrar');
            Route::post('/{escuela}/{periodo}/configuracion', [NivelacionGestionController::class, 'guardarConfiguracion'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.nivelacion.criterios')->name('configuracion');
            Route::post('/{escuela}/{periodo}/criterios', [NivelacionGestionController::class, 'guardarCriterio'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.nivelacion.criterios')->name('criterios.guardar');
            Route::post('/{escuela}/{periodo}/f1/csv', [NivelacionGestionController::class, 'recepcionarF1Csv'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.nivelacion.recepcion')->name('f1.csv');
            Route::post('/{escuela}/{periodo}/f1/{estudiante}/confirmar', [NivelacionGestionController::class, 'confirmarF1'])
                ->whereNumber(['escuela', 'periodo', 'estudiante'])
                ->middleware('can:seguimiento-estudiante.nivelacion.gestionar')->name('f1.confirmar');
            Route::post('/{escuela}/{periodo}/f1/{estudiante}/reevaluar', [NivelacionGestionController::class, 'reevaluarF1'])
                ->whereNumber(['escuela', 'periodo', 'estudiante'])
                ->middleware('can:seguimiento-estudiante.nivelacion.gestionar')->name('f1.reevaluar');
            Route::post('/{escuela}/{periodo}/programas', [NivelacionGestionController::class, 'crearPrograma'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.nivelacion.gestionar')->name('programas.crear');
            Route::post('/{escuela}/{periodo}/programas/{programa}/publicar', [NivelacionGestionController::class, 'publicarPrograma'])
                ->whereNumber(['escuela', 'periodo', 'programa'])
                ->middleware('can:seguimiento-estudiante.nivelacion.gestionar')->name('programas.publicar');
            Route::post('/{escuela}/{periodo}/programas/{programa}/resultados', [NivelacionGestionController::class, 'recepcionarResultados'])
                ->whereNumber(['escuela', 'periodo', 'programa'])
                ->middleware('can:seguimiento-estudiante.nivelacion.recepcion')->name('programas.resultados');
            Route::post('/{escuela}/{periodo}/programas/{programa}/cierre-f3', [NivelacionGestionController::class, 'publicarCierreF3'])
                ->whereNumber(['escuela', 'periodo', 'programa'])
                ->middleware('can:seguimiento-estudiante.nivelacion.gestionar')->name('programas.cierre');
        });
        Route::post('/nivelacion/grupos/{grupo}/inscribir-voluntario', [NivelacionGestionController::class, 'inscribirVoluntario'])
            ->whereNumber('grupo')->name('nivelacion.voluntario');
        Route::prefix('informes-f7')->name('informes.')->group(function () {
            Route::get('/', [InformesIndicadoresController::class, 'index'])
                ->middleware('can:seguimiento-estudiante.f7.editar')->name('index');
            Route::post('/{escuela}/{periodo}', [InformesIndicadoresController::class, 'guardarF7'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.f7.editar')->name('guardar');
            Route::post('/{informe}/revisar', [InformesIndicadoresController::class, 'revisarF7'])
                ->whereNumber('informe')
                ->middleware('can:seguimiento-estudiante.f7.consolidar')->name('revisar');
            Route::post('/{escuela}/{periodo}/consolidar', [InformesIndicadoresController::class, 'consolidarF7'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.f7.consolidar')->name('consolidar');
            Route::post('/{escuela}/{periodo}/sincronizar-calidad', [InformesIndicadoresController::class, 'sincronizarCalidad'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.indicadores.sincronizar')->name('calidad.sincronizar');
            Route::post('/{escuela}/{periodo}/piloto-predictivo', [InformesIndicadoresController::class, 'ejecutarPiloto'])
                ->whereNumber(['escuela', 'periodo'])
                ->middleware('can:seguimiento-estudiante.piloto.ejecutar')->name('piloto.ejecutar');
        });
        Route::get('/estudiantes/{estudiante}/expediente', [SeguimientoEstudianteController::class, 'expediente'])
            ->whereNumber('estudiante')
            ->name('expediente');
        Route::get('/mis-tutorias/{solicitud}/constancia.pdf', [SeguimientoEstudianteController::class, 'constanciaTutoria'])
            ->whereNumber('solicitud')->name('solicitudes.tutoria.constancia');
        Route::post('/estudiantes/{estudiante}/solicitudes/tutoria', [SeguimientoEstudianteController::class, 'solicitarTutoria'])
            ->whereNumber('estudiante')
            ->middleware(['can:seguimiento-estudiante.solicitud.create', 'throttle:10,1'])
            ->name('solicitudes.tutoria.store');
        Route::post('/estudiantes/{estudiante}/solicitudes/tutoria/{solicitud}/programar', [SeguimientoEstudianteController::class, 'programarTutoria'])
            ->whereNumber(['estudiante', 'solicitud'])
            ->middleware(['can:seguimiento-estudiante.tutoria.view', 'can:seguimiento-estudiante.tutoria.programar'])
            ->name('solicitudes.tutoria.programar');
        Route::post('/estudiantes/{estudiante}/solicitudes/tutoria/{solicitud}/solicitar-cambio', [SeguimientoEstudianteController::class, 'solicitarCambioTutoria'])
            ->whereNumber(['estudiante', 'solicitud'])
            ->middleware(['can:seguimiento-estudiante.solicitud.create'])
            ->name('solicitudes.tutoria.cambio');
        Route::middleware('can:seguimiento-estudiante.consejeria.view')->prefix('consejeria')->name('consejeria.')->group(function () {
            Route::get('/', [ConsejeriaController::class, 'index'])->name('index');
            Route::post('/disponibilidad', [ConsejeriaController::class, 'guardarDisponibilidad'])->name('disponibilidad.guardar');
            Route::post('/disponibilidad/{bloque}/desactivar', [ConsejeriaController::class, 'desactivarDisponibilidad'])->whereNumber('bloque')->name('disponibilidad.desactivar');
            Route::post('/solicitar', [ConsejeriaController::class, 'solicitar'])->name('solicitar');
            Route::post('/solicitudes/{solicitud}/reservar', [ConsejeriaController::class, 'reservar'])->whereNumber('solicitud')->name('reservar');
            Route::post('/solicitudes/{solicitud}/cancelar', [ConsejeriaController::class, 'cancelar'])->whereNumber('solicitud')->name('cancelar');
            Route::post('/grupal', [ConsejeriaController::class, 'programarGrupal'])->name('grupal.programar');
            Route::post('/grupal/{grupal}/cancelar', [ConsejeriaController::class, 'cancelarGrupal'])->whereNumber('grupal')->name('grupal.cancelar');
            Route::post('/atenciones/{atencion}/resultado', [ConsejeriaController::class, 'resultado'])->whereNumber('atencion')->name('resultado');
        });
        Route::post('/estudiantes/{estudiante}/cambio-tutor', [SeguimientoEstudianteController::class, 'solicitarCambioTutor'])
            ->whereNumber('estudiante')
            ->middleware(['can:seguimiento-estudiante.solicitud.create'])
            ->name('solicitudes.tutoria.cambio-tutor');
        Route::middleware(['can:seguimiento-estudiante.tutoria.view', 'can:seguimiento-estudiante.tutoria.programar'])->group(function () {
            Route::post('/estudiantes/{estudiante}/seguimientos', [SeguimientoEstudianteController::class, 'abrirSeguimiento'])
                ->whereNumber('estudiante')->name('seguimientos.abrir');
            Route::post('/estudiantes/{estudiante}/seguimientos/{seguimiento}/revision', [SeguimientoEstudianteController::class, 'registrarRevisionSeguimiento'])
                ->whereNumber(['estudiante', 'seguimiento'])->name('seguimientos.revision');
            Route::post('/estudiantes/{estudiante}/seguimientos/{seguimiento}/cerrar', [SeguimientoEstudianteController::class, 'cerrarSeguimiento'])
                ->whereNumber(['estudiante', 'seguimiento'])->name('seguimientos.cerrar');
            Route::post('/estudiantes/{estudiante}/derivaciones', [SeguimientoEstudianteController::class, 'derivarBienestar'])
                ->whereNumber('estudiante')->name('derivaciones.remitir');
            Route::post('/estudiantes/{estudiante}/derivaciones/{derivacion}/contrarreferencia', [SeguimientoEstudianteController::class, 'registrarContrarreferencia'])
                ->whereNumber(['estudiante', 'derivacion'])->name('derivaciones.contrarreferencia');
            Route::post('/estudiantes/{estudiante}/derivaciones/{derivacion}/sincronizar-bienestar', [SeguimientoEstudianteController::class, 'sincronizarDerivacionBienestar'])
                ->whereNumber(['estudiante', 'derivacion'])->name('derivaciones.sincronizar');
            Route::post('/estudiantes/{estudiante}/derivaciones/{derivacion}/cerrar', [SeguimientoEstudianteController::class, 'cerrarDerivacion'])
                ->whereNumber(['estudiante', 'derivacion'])->name('derivaciones.cerrar');
        });
        Route::post('/estudiantes/{estudiante}/solicitudes/tutoria/{solicitud}/{accion}', [SeguimientoEstudianteController::class, 'programarTutoria'])
            ->whereNumber(['estudiante', 'solicitud'])
            ->whereIn('accion', ['reprogramar', 'cancelar', 'mantener', 'registrar', 'corregir', 'cumplir'])
            ->middleware(['can:seguimiento-estudiante.tutoria.view', 'can:seguimiento-estudiante.tutoria.programar'])
            ->name('solicitudes.tutoria.resolver');
    });
