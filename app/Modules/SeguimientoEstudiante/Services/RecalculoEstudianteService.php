<?php

namespace App\Modules\SeguimientoEstudiante\Services;

use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\TrayectoriaService;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\SincronizacionFuentes;
use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Illuminate\Support\Facades\DB;

class RecalculoEstudianteService
{
    public function __construct(
        private readonly MatriculasParaRecepcion $matriculas,
        private readonly SincronizacionFuentes $fuentes,
        private readonly CorteSat $sat,
        private readonly TrayectoriaService $trayectoria,
    ) {}

    /**
     * Reconcilia la evidencia mixta (Matrículas oficial + cortes CSV confirmados) para un estudiante
     * y ejecuta el recálculo de SAT y Trayectoria cuando aplica al ámbito.
     */
    public function recalcular(int $escuela, int $periodo, int $estudiante, int $idLote, int $version): array
    {
        $oficial = $this->matriculas->resumenEstudiante($escuela, $periodo, $estudiante);
        $this->fuentes->registrarExito(
            fuente: 'gestion_matriculas',
            escuela: $escuela,
            periodo: $periodo,
            origen: 'app/Shared/MatriculasParaRecepcion',
            version: "{$idLote}.{$version}",
            detalle: 'Lectura oficial conciliada para recálculo de seguimiento.',
        );

        $corteMatriculas = DB::table('seguimiento_estudiante.v_matricula_corte')
            ->where('id_escuela', $escuela)
            ->where('id_periodo', $periodo)
            ->where('id_estudiante', $estudiante)
            ->get(['id_seccion', 'veces', 'fecha_corte']);

        $corteAsistencia = DB::table('seguimiento_estudiante.v_asistencia_corte')
            ->where('id_escuela', $escuela)
            ->where('id_periodo', $periodo)
            ->where('id_estudiante', $estudiante)
            ->get(['id_seccion', 'total', 'faltas', 'fecha_corte']);

        $satCambios = $this->sat->procesar($escuela, $periodo, $estudiante);
        $trayectoria = $this->trayectoria->evaluar($escuela, $periodo, $estudiante);

        return [
            'oficial' => $oficial,
            'matriculas_corte' => $corteMatriculas,
            'asistencias_corte' => $corteAsistencia,
            'sat_cambios' => $satCambios,
            'trayectoria' => $trayectoria,
        ];
    }
}
