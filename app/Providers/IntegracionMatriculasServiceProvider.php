<?php

namespace App\Providers;

use App\Modules\SeguimientoEstudiante\Services\Secretaria\ColaRecepcion;
use App\Shared\Events\MatriculasOficialesModificadas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Conecta cambios directos en Gestión de Matrículas con la cola durable de recálculo
 * de Seguimiento al Estudiante sin acoplar esquemas ni exigir carga de CSV.
 */
final class IntegracionMatriculasServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(MatriculasOficialesModificadas::class, function (MatriculasOficialesModificadas $evento): void {
            if ($evento->estudiantesIds === [] || DB::getDriverName() !== 'pgsql') {
                return;
            }

            app(ColaRecepcion::class)->encolarDirecto(
                $evento->escuela,
                $evento->periodo,
                $evento->estudiantesIds,
                $evento->origen,
                $evento->referencia,
            );
        });
    }
}
