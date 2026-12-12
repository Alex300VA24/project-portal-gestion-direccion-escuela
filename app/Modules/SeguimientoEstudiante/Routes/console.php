<?php

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Jobs\GenerarRecordatoriosTutoria;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use Illuminate\Support\Facades\Artisan;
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
