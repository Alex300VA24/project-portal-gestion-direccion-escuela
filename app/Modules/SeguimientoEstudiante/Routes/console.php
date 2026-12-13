<?php

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Jobs\GenerarRecordatoriosTutoria;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\NivelacionAutomatizacionService;
use App\Modules\SeguimientoEstudiante\Services\Sat\ContinuidadService;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionAutomaticaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\DerivacionBienestarService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\SeguimientoIndividualService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

Artisan::command('seguimiento-estudiante:titular-accesos {email : Correo de la cuenta del portal} {--revocar : Retira el permiso global de gestión de accesos}', function (SeguimientoEstudianteService $identidad) {
    $email = trim((string) $this->argument('email'));
    $cuenta = User::query()->whereRaw('lower(email) = lower(?)', [$email])->first();
    if ($cuenta === null) {
        $this->error("No existe una cuenta registrada con el correo {$email}.");

        return 1;
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $permiso = Permission::findOrCreate('seguimiento-estudiante.accesos.gestionar', 'web');

    if ($this->option('revocar')) {
        $cuenta->revokePermissionTo($permiso);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->info("Permiso de gestión de accesos revocado para {$cuenta->email}.");

        return 0;
    }

    if ($identidad->personaActual($cuenta) === null) {
        $this->error("La cuenta {$cuenta->email} requiere identidad institucional activa vinculada antes de administrarse como titular.");

        return 1;
    }

    if (! $cuenta->can('seguimiento-estudiante.view')) {
        $this->error("La cuenta {$cuenta->email} necesita acceso base al módulo (seguimiento-estudiante.view).");

        return 1;
    }

    $cuenta->givePermissionTo($permiso);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->info("Cuenta {$cuenta->email} designada para administrar accesos de Seguimiento.");

    return 0;
})->purpose('Designar o revocar la cuenta autorizada para administrar accesos de Seguimiento al Estudiante');

Artisan::command('seguimiento-estudiante:recordatorios {--days=1 : Días adicionales al día actual}', function () {
    $dias = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 30]]);
    if ($dias === false) {
        $this->error('Indica un número entero de 0 a 30 días.');

        return 1;
    }

    GenerarRecordatoriosTutoria::dispatch($dias)->onQueue('seguimiento-estudiante');
    $this->info('Trabajo de recordatorios despachado.');

    return 0;
})->purpose('Generar avisos internos para próximas citas de Tutoría');

Schedule::command('seguimiento-estudiante:recordatorios')
    ->dailyAt('08:00')
    ->timezone('America/Lima')
    ->withoutOverlapping(15);

Artisan::command('seguimiento-estudiante:recuperar-recepciones', function (ColaRecepcion $cola) {
    $recuperados = $cola->recuperarVencidos();
    $this->info("Lotes reencolados: {$recuperados}");

    return 0;
})->purpose('Recuperar trabajos de recepción cuyo lease venció en cola');

Schedule::command('seguimiento-estudiante:recuperar-recepciones')
    ->everyFiveMinutes()
    ->withoutOverlapping(15);

Artisan::command('seguimiento-estudiante:evaluar-cortes', function (CorteSat $sat) {
    $hoy = now('America/Lima')->toDateString();
    $ambitos = DB::table($sat::CRITERIOS.' as c')
        ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'c.id_periodo')
        ->where('p.estado', 'Activo')->where('p.fecha_inicio', '<=', $hoy)->where('p.fecha_fin', '>=', $hoy)
        ->distinct()->get(['c.id_escuela', 'c.id_periodo']);
    $errores = 0;
    foreach ($ambitos as $ambito) {
        try {
            $sat->procesar((int) $ambito->id_escuela, (int) $ambito->id_periodo);
        } catch (Throwable $error) {
            report($error);
            $errores++;
        }
    }

    return $errores > 0 ? 1 : 0;
})->purpose('Reevaluar la evidencia de los cortes SAT aprobados');

Schedule::command('seguimiento-estudiante:evaluar-cortes')->everyFiveMinutes()->withoutOverlapping(30);

Artisan::command('seguimiento-estudiante:asignar-tutores', function (AsignacionAutomaticaService $automatica) {
    $asignadas = $automatica->ejecutarProgramada();
    $this->info("Asignaciones automáticas aplicadas: {$asignadas}");

    return 0;
})->purpose('Ejecutar asignación automática de tutores en ámbitos habilitados');

Schedule::command('seguimiento-estudiante:asignar-tutores')
    ->dailyAt('07:30')
    ->timezone('America/Lima')
    ->withoutOverlapping(15);

Artisan::command('seguimiento-estudiante:vigilar-seguimientos', function (SeguimientoIndividualService $seg, DerivacionBienestarService $derivaciones) {
    $rev = $seg->notificarRevisionesVencidas();
    $f6 = $derivaciones->marcarVencidas();
    $this->info("Revisiones notificadas: {$rev}. Derivaciones F6 vencidas: {$f6}");

    return 0;
})->purpose('Notificar revisiones vencidas y derivaciones F6-A fuera de plazo');

Schedule::command('seguimiento-estudiante:vigilar-seguimientos')
    ->dailyAt('08:15')
    ->timezone('America/Lima')
    ->withoutOverlapping(15);

Artisan::command('seguimiento-estudiante:conciliar-nivelacion', function (NivelacionAutomatizacionService $nivelacion) {
    $inscritos = $nivelacion->conciliarProgramado();
    $this->info("Inscripciones obligatorias de nivelación conciliadas: {$inscritos}");

    return 0;
})->purpose('Conciliar diagnósticos F1 confirmados e inscripciones obligatorias a Nivelación');

Schedule::command('seguimiento-estudiante:conciliar-nivelacion')
    ->hourly()
    ->timezone('America/Lima')
    ->withoutOverlapping(15);

Artisan::command('seguimiento-estudiante:evaluar-continuidad {--corte= : Fecha de corte YYYY-MM-DD}', function (ContinuidadService $continuidad) {
    $hoy = now('America/Lima')->toDateString();
    $corte = $this->option('corte') ?: $hoy;
    $ambitos = DB::table('seguimiento_estudiante.coordinacion_ambito as ca')
        ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'ca.id_periodo')
        ->where('p.estado', 'Activo')
        ->where('p.fecha_inicio', '<=', $hoy)
        ->where('p.fecha_fin', '>=', $hoy)
        ->distinct()
        ->get(['ca.id_escuela', 'ca.id_periodo']);

    $encolados = 0;
    foreach ($ambitos as $ambito) {
        $res = $continuidad->despacharTanda((int) $ambito->id_escuela, (int) $ambito->id_periodo, (string) $corte);
        $encolados += $res['estudiantes'];
    }
    $this->info("Tandas de continuidad despachadas para {$encolados} registro(s).");

    return 0;
})->purpose('Detectar automáticamente continuidad y causas oficiales al corte por escuela y período');

Schedule::command('seguimiento-estudiante:evaluar-continuidad')
    ->dailyAt('06:30')
    ->timezone('America/Lima')
    ->withoutOverlapping(30);
