<?php

namespace App\Providers;

use App\Modules\Bienestar\Contracts\FuenteAcademicaInterface;
use App\Shared\Services\Integraciones\FuenteAcademicaDesdeMatricula;
use Illuminate\Support\ServiceProvider;

/**
 * Conecta Bienestar con sus datos académicos: la matrícula, las notas y la asistencia salen de Matricular
 * no Regular. Se registra después de BienestarServiceProvider para reemplazar su fuente de ejemplo.
 */
final class IntegracionBienestarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FuenteAcademicaInterface::class, FuenteAcademicaDesdeMatricula::class);
    }
}
