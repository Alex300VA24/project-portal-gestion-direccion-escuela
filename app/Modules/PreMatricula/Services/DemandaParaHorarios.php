<?php

namespace App\Modules\PreMatricula\Services;

use App\Modules\PreMatricula\Models\RevisionSolicitud;
use App\Modules\PreMatricula\Models\SolicitudPrematricula;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Puente Prematrícula -> Gestión de Horarios.
 *
 * Prematrícula es dueña de sus datos y expone la demanda con el contrato que Horarios declaró
 * (ProveedorDemandaAcademica); Horarios no lee el esquema prematricula. Este módulo no importa clases de
 * Horarios: el enlace entre ambos vive en app/Shared/Services/Integraciones.
 *
 * Reglas de la captura:
 *  - Solo cuentan solicitudes ENVIADAS, en su revisión vigente de envío. Los borradores no son demanda.
 *  - Se filtra por escuela mediante core.plan_estudios; la demanda de una escuela no se mezcla con otra.
 *  - "completa" solo es verdadera si el período tiene ventanas y ninguna sigue abierta: mientras la
 *    prematrícula esté en curso, Horarios debe rechazar la captura.
 *  - "version" es la fecha de envío más reciente (epoch): crece cuando entra una prematrícula nueva y
 *    se repite si no hubo cambios, lo que mantiene la idempotencia de Horarios.
 *  - No es matrícula: es una estimación de demanda.
 */
final class DemandaParaHorarios
{
    public const FUENTE = 'prematricula.revision_curso';

    public function obtener(int $escuela, int $periodo): array
    {
        $ahora = CarbonImmutable::now(VentanaPrematricula::ZONA_HORARIA);

        $filas = DB::table('prematricula.solicitud_prematricula as s')
            ->join('prematricula.revision_solicitud as r', function ($join): void {
                $join->on('r.id_revision', '=', 's.id_revision_vigente')
                    ->on('r.id_solicitud', '=', 's.id_solicitud')
                    ->where('r.motivo', '=', RevisionSolicitud::MOTIVO_ENVIO);
            })
            ->join('prematricula.revision_curso as rc', 'rc.id_revision', '=', 'r.id_revision')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'rc.id_curso_plan')
            ->join('core.plan_estudios as p', 'p.id_plan', '=', 'cp.id_plan')
            ->where('s.id_periodo', $periodo)
            ->where('s.estado', SolicitudPrematricula::ESTADO_ENVIADA)
            ->where('p.id_escuela', $escuela)
            ->groupBy('rc.id_curso_plan', 'cp.id_plan', 'cp.id_curso')
            ->select(['rc.id_curso_plan', 'cp.id_plan', 'cp.id_curso'])
            ->selectRaw('COUNT(DISTINCT s.id_estudiante)::int AS total')
            ->selectRaw("COUNT(DISTINCT s.id_estudiante) FILTER (WHERE rc.preferencia_turno = 'MANANA')::int AS manana")
            ->selectRaw("COUNT(DISTINCT s.id_estudiante) FILTER (WHERE rc.preferencia_turno = 'TARDE')::int AS tarde")
            ->orderBy('rc.id_curso_plan')
            ->get()
            ->map(fn ($f) => (array) $f)
            ->all();

        $ultimoEnvio = DB::table('prematricula.solicitud_prematricula as s')
            ->join('prematricula.revision_solicitud as r', 'r.id_revision', '=', 's.id_revision_vigente')
            ->where('s.id_periodo', $periodo)
            ->where('s.estado', SolicitudPrematricula::ESTADO_ENVIADA)
            ->max('r.enviada_en');

        $ventanas = DB::table('prematricula.cronograma_prematricula')->where('id_periodo', $periodo);
        $hayVentanas = (clone $ventanas)->exists();
        $abiertas = (clone $ventanas)->where('fecha_inicio', '<=', $ahora)->where('fecha_fin', '>', $ahora)->exists();

        return self::armar($escuela, $periodo, $filas, $ultimoEnvio, $hayVentanas && ! $abiertas, $ahora);
    }

    /**
     * @param  list<array{id_curso_plan:int,id_plan:int,id_curso:int,total:int,manana:int,tarde:int}>  $filas
     * @return array<string, mixed>
     */
    public static function armar(int $escuela, int $periodo, array $filas, ?string $ultimoEnvio, bool $completa, CarbonImmutable $capturadaEn): array
    {
        $cursos = array_map(static function (array $f): array {
            $total = (int) $f['total'];
            $manana = min((int) $f['manana'], $total);
            $tarde = min((int) $f['tarde'], $total - $manana);

            return [
                'id_plan' => (int) $f['id_plan'],
                'id_curso' => (int) $f['id_curso'],
                'id_curso_plan' => (int) $f['id_curso_plan'],
                'total' => $total,
                'manana' => $manana,
                'tarde' => $tarde,
            ];
        }, array_values($filas));

        return [
            'escuela' => $escuela,
            'periodo' => $periodo,
            'completa' => $completa,
            'fuente' => self::FUENTE,
            'version' => max(1, $ultimoEnvio === null ? 1 : CarbonImmutable::parse($ultimoEnvio)->getTimestamp()),
            'capturada_en' => $capturadaEn->format('Y-m-d\TH:i:sP'),
            'cursos' => $cursos,
        ];
    }
}
