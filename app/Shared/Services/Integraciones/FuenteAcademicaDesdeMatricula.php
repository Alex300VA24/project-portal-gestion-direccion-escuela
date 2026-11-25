<?php

namespace App\Shared\Services\Integraciones;

use App\Modules\Bienestar\Contracts\FuenteAcademicaInterface;
use App\Modules\Bienestar\DTO\RegistroAcademicoDTO;
use App\Modules\GestionMatriculas\Services\RegistrosAcademicos;
use Illuminate\Support\Facades\DB;

/**
 * Entrega a Bienestar los datos académicos reales de Matricular no Regular.
 *
 * Bienestar declara qué necesita (FuenteAcademicaInterface) y Matricular no Regular es dueño de los
 * datos (RegistrosAcademicos). Ningún módulo importa al otro: este puente vive en app/Shared, que es el
 * único lugar donde la regla de módulos permite unirlos.
 */
final class FuenteAcademicaDesdeMatricula implements FuenteAcademicaInterface
{
    public function __construct(private readonly RegistrosAcademicos $registros) {}

    public function obtenerRegistrosPeriodo(string $periodo): array
    {
        return array_map(fn (array $r) => new RegistroAcademicoDTO(
            codigoEstudiante: $r['codigo'],
            periodo: $r['periodo'],
            curso: $r['curso'],
            vecesCursado: $r['veces'],
            porcentajeInasistencia: $r['inasistencia'],
            creditosMatriculadosPeriodo: $r['creditos_periodo'],
            creditosPendientesEgreso: $r['creditos_pendientes'],
            promedioPonderado: $r['promedio'],
        ), $this->registros->delPeriodo($periodo));
    }

    public function obtenerEstudiantesDocente(string $codigoDocente, string $periodo): array
    {
        return $this->registros->delDocente($codigoDocente, $periodo);
    }

    public function buscarEstudiantePorCodigo(string $codigoEstudiante): ?object
    {
        $estudiante = DB::table('core.estudiante as e')
            ->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')
            ->leftJoin('core.escuela_profesional as ep', 'ep.id_escuela', '=', 'e.id_escuela')
            ->where('e.codigo_universitario', $codigoEstudiante)
            ->first(['e.id_estudiante', 'e.codigo_universitario as codigo', 'p.nombres', 'p.apellido_paterno', 'p.apellido_materno', 'ep.nombre as escuela']);

        if (! $estudiante) {
            return null;
        }

        return (object) [
            'id_estudiante' => (int) $estudiante->id_estudiante,
            'codigo' => (string) $estudiante->codigo,
            'nombres' => (string) $estudiante->nombres,
            'apellidos' => trim("{$estudiante->apellido_paterno} {$estudiante->apellido_materno}"),
            'escuela' => (string) ($estudiante->escuela ?? 'Escuela de Informática'),
        ];
    }
}
