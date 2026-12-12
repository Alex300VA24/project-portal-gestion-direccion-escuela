<?php

namespace App\Shared\Services\Integraciones;

use App\Modules\Bienestar\Models\CasoBienestar;
use App\Modules\Bienestar\Services\CasoBienestarService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Puente de integración F6-A / F6-B entre Seguimiento al Estudiante y Bienestar.
 * Nunca traslada notas privadas de Tutoría ni contenido clínico fuera de su módulo dueño.
 */
final class BienestarParaSeguimiento
{
    public function __construct(private readonly CasoBienestarService $casos) {}

    /** Entrega una derivación académica F6-A a Bienestar y devuelve el id_caso creado. */
    public function remitirCasoAcademico(int $estudiante, int $personaActor, string $areaDestino, string $resumenAutorizado): int
    {
        $usuarioSeguridad = DB::table('seguridad.usuario')
            ->where('id_persona', $personaActor)
            ->where('estado', 'Activo')
            ->value('id_usuario');

        if ($usuarioSeguridad === null) {
            throw new RuntimeException('El actor no tiene usuario institucional activo para remitir a Bienestar.');
        }

        $tipoCaso = DB::table('bienestar.tipo_caso')->orderBy('id_tipo_caso')->value('id_tipo_caso');
        if ($tipoCaso === null) {
            $tipoCaso = DB::table('bienestar.tipo_caso')->insertGetId([
                'nombre' => 'Orientación Académica y Psicopedagógica',
            ], 'id_tipo_caso');
        }

        $caso = $this->casos->abrir([
            'id_estudiante' => $estudiante,
            'id_tipo_caso' => (int) $tipoCaso,
            'descripcion' => "Remisión F6-A ({$areaDestino}): {$resumenAutorizado}",
        ], 'Derivación académica recibida desde Seguimiento al Estudiante.', (int) $usuarioSeguridad);

        return (int) $caso->id_caso;
    }

    /** Consulta el estado vigente del caso en Bienestar sin exponer contenido clínico privado. */
    public function estadoCaso(int $idCaso): ?string
    {
        return CasoBienestar::query()->where('id_caso', $idCaso)->value('estado');
    }
}
