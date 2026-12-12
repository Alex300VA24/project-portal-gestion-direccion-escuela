<?php

namespace App\Modules\SeguimientoEstudiante\Services\Tutoria;

use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\SolicitudTutoriaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AsignacionAutomaticaService
{
    public const CONFIG = 'seguimiento_estudiante.tutoria_configuracion';

    public function __construct(
        private readonly AsignacionTutoriaService $asignaciones,
        private readonly ExpedientePolicy $policy,
    ) {}

    public function configuracion(int $escuela, int $periodo): object
    {
        DB::table(self::CONFIG)->insertOrIgnore(['id_escuela' => $escuela, 'id_periodo' => $periodo]);

        return DB::table(self::CONFIG)->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])->first();
    }

    public function actualizarConfiguracion(
        int $persona,
        int $cuenta,
        int $escuela,
        int $periodo,
        bool $automatica,
        int $capacidadTutor,
        int $plazoDerivacionDias,
        int $revision,
    ): void {
        DB::transaction(function () use ($persona, $cuenta, $escuela, $periodo, $automatica, $capacidadTutor, $plazoDerivacionDias, $revision): void {
            $ambito = $this->asignaciones->ambitos($persona)
                ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)
                ->sharedLock()->first(['ambito.id_persona']);
            throw_if($ambito === null, ModelNotFoundException::class);

            DB::table(self::CONFIG)->insertOrIgnore(['id_escuela' => $escuela, 'id_periodo' => $periodo]);
            $actual = DB::table(self::CONFIG)->where(['id_escuela' => $escuela, 'id_periodo' => $periodo])->lockForUpdate()->first();
            if ((int) $actual->revision !== $revision) {
                throw ValidationException::withMessages(['revision' => 'La configuración cambió. Recarga la página.']);
            }

            DB::table(self::CONFIG)->where('id', $actual->id)->update([
                'asignacion_automatica' => $automatica,
                'capacidad_tutor' => $capacidadTutor,
                'plazo_derivacion_dias' => $plazoDerivacionDias,
                'revision' => (int) $actual->revision + 1,
                'actualizado_por' => $cuenta,
                'actualizado_en' => now(),
            ]);
        });
    }

    public function propuesta(int $persona, int $escuela, int $periodo): array
    {
        $ambito = $this->asignaciones->ambitos($persona)
            ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)
            ->first(['ambito.id_persona']);
        throw_if($ambito === null, ModelNotFoundException::class);

        return $this->construirPropuesta($escuela, $periodo);
    }

    public function ejecutarConfirmada(int $persona, int $cuenta, int $escuela, int $periodo, ?string $firmaEsperada = null): array
    {
        return DB::transaction(function () use ($persona, $cuenta, $escuela, $periodo, $firmaEsperada): array {
            SolicitudTutoriaService::bloquearAgenda();
            $ambito = $this->asignaciones->ambitos($persona)
                ->where('ambito.id_escuela', $escuela)->where('ambito.id_periodo', $periodo)
                ->sharedLock()->first(['ambito.id_persona']);
            throw_if($ambito === null, ModelNotFoundException::class);

            $plan = $this->construirPropuesta($escuela, $periodo);
            if ($firmaEsperada !== null && $plan['firma'] !== $firmaEsperada) {
                throw ValidationException::withMessages(['propuesta' => 'La propuesta cambió. Revisa la lista actualizada antes de confirmar.']);
            }

            $aplicadas = 0;
            foreach ($plan['asignaciones'] as $item) {
                $this->asignaciones->asignar($persona, $cuenta, $escuela, $periodo, [
                    'id_estudiante' => $item['id_estudiante'],
                    'id_docente' => $item['id_docente'],
                    'id_asignacion' => 0,
                    'motivo' => 'Asignación automática priorizada por riesgo ('.$item['etiqueta_prioridad'].').',
                ]);
                $aplicadas++;
            }

            return ['aplicadas' => $aplicadas, 'pendientes' => $plan['pendientes']];
        });
    }

    public function ejecutarProgramada(): int
    {
        $hoy = now('America/Lima')->toDateString();
        $activos = DB::table(self::CONFIG.' as cfg')
            ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'cfg.id_periodo')
            ->join('seguimiento_estudiante.coordinacion_ambito as ca', fn ($j) => $j
                ->on('ca.id_escuela', '=', 'cfg.id_escuela')->on('ca.id_periodo', '=', 'cfg.id_periodo'))
            ->join('seguimiento_estudiante.identidad_cuenta as ic', 'ic.id_persona', '=', 'ca.id_persona')
            ->where('cfg.asignacion_automatica', true)
            ->where('p.estado', 'Activo')
            ->where('p.fecha_inicio', '<=', $hoy)
            ->where('p.fecha_fin', '>=', $hoy)
            ->get(['cfg.id_escuela', 'cfg.id_periodo', 'ca.id_persona', 'ic.id_usuario']);

        $total = 0;
        foreach ($activos as $ambito) {
            $res = $this->ejecutarConfirmada(
                (int) $ambito->id_persona,
                (int) $ambito->id_usuario,
                (int) $ambito->id_escuela,
                (int) $ambito->id_periodo,
            );
            $total += $res['aplicadas'];
        }

        return $total;
    }

    private function construirPropuesta(int $escuela, int $periodo): array
    {
        $hoy = now('America/Lima')->toDateString();
        $config = $this->configuracion($escuela, $periodo);

        $candidatos = DB::table('core.estudiante as e')
            ->join('core.persona as per', 'per.id_persona', '=', 'e.id_persona')
            ->leftJoin(ExpedienteLongitudinalService::TABLA.' as exp', 'exp.id_estudiante', '=', 'e.id_estudiante')
            ->where('e.id_escuela', $escuela)
            ->where('e.estado', 'Activo')
            ->where(fn ($q) => $q->whereNull('exp.ciclo')->orWhere('exp.ciclo', 'ACTIVO'))
            ->whereNotExists($this->policy->tutoriasVigentes()
                ->whereColumn('asignacion.id_estudiante', 'e.id_estudiante')
                ->where('asignacion.id_periodo', $periodo))
            ->whereNotExists(DB::table('seguimiento_estudiante.tutor_asignacion as ta')
                ->whereColumn('ta.id_estudiante', 'e.id_estudiante')
                ->where('ta.id_periodo', $periodo)
                ->where('ta.tipo', 'Tutoria')
                ->where('ta.estado', 'Activa')
                ->where(fn ($q) => $q->whereNull('ta.fecha_fin')->orWhere('ta.fecha_fin', '>=', $hoy)))
            ->orderBy('e.id_estudiante')
            ->get(['e.id_estudiante', 'e.codigo_universitario', 'per.nombres', 'per.apellido_paterno']);

        $elegibles = [];
        foreach ($candidatos as $est) {
            $prioridad = $this->prioridadEstudiante($escuela, $periodo, (int) $est->id_estudiante);
            if ($prioridad === null) {
                continue;
            }
            $elegibles[] = [
                'id_estudiante' => (int) $est->id_estudiante,
                'codigo_universitario' => $est->codigo_universitario,
                'nombre' => trim($est->nombres.' '.$est->apellido_paterno),
                'prioridad' => $prioridad['orden'],
                'etiqueta_prioridad' => $prioridad['etiqueta'],
            ];
        }

        usort($elegibles, fn (array $a, array $b) => [$a['prioridad'], $a['id_estudiante']] <=> [$b['prioridad'], $b['id_estudiante']]);

        $tutores = DB::table('seguimiento_estudiante.tutor_habilitado as h')
            ->join('core.docente as d', 'd.id_docente', '=', 'h.id_docente')
            ->join('core.persona as per', 'per.id_persona', '=', 'd.id_persona')
            ->where('h.id_escuela', $escuela)
            ->where('h.id_periodo', $periodo)
            ->where('d.estado', 'Activo')
            ->whereNotExists(DB::table('seguimiento_estudiante.coordinacion_ambito as c')
                ->whereColumn('c.id_persona', 'd.id_persona')
                ->where('c.id_escuela', $escuela)
                ->where('c.id_periodo', $periodo))
            ->orderBy('d.id_docente')
            ->get(['d.id_docente', 'd.codigo_docente', 'per.nombres', 'per.apellido_paterno', 'h.capacidad'])
            ->map(function ($t) use ($periodo, $hoy, $config) {
                $carga = DB::table('seguimiento_estudiante.tutor_asignacion')
                    ->where('id_docente', $t->id_docente)
                    ->where('id_periodo', $periodo)
                    ->where('tipo', 'Tutoria')
                    ->where('estado', 'Activa')
                    ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $hoy))
                    ->distinct()->count('id_estudiante');

                return [
                    'id_docente' => (int) $t->id_docente,
                    'codigo_docente' => $t->codigo_docente,
                    'nombre' => trim($t->nombres.' '.$t->apellido_paterno),
                    'carga' => (int) $carga,
                    'capacidad' => min((int) ($t->capacidad ?: $config->capacidad_tutor), (int) $config->capacidad_tutor),
                ];
            })
            ->all();

        $asignaciones = [];
        $pendientes = [];
        foreach ($elegibles as $est) {
            $elegido = null;
            foreach ($tutores as $idx => $tutor) {
                if ($tutor['carga'] >= $tutor['capacidad']) {
                    continue;
                }
                if ($elegido === null || [$tutor['carga'], $tutor['id_docente']] < [$tutores[$elegido]['carga'], $tutores[$elegido]['id_docente']]) {
                    $elegido = $idx;
                }
            }

            if ($elegido === null) {
                $pendientes[] = $est + ['motivo' => 'Sin tutor habilitado con cupo disponible.'];

                continue;
            }

            $tutores[$elegido]['carga']++;
            $asignaciones[] = $est + [
                'id_docente' => $tutores[$elegido]['id_docente'],
                'codigo_docente' => $tutores[$elegido]['codigo_docente'],
                'tutor_nombre' => $tutores[$elegido]['nombre'],
            ];
        }

        $firma = hash('sha256', json_encode([$asignaciones, $pendientes], JSON_THROW_ON_ERROR));

        return [
            'config' => $config,
            'asignaciones' => $asignaciones,
            'pendientes' => $pendientes,
            'firma' => $firma,
        ];
    }

    /** @return array{orden:int,etiqueta:string}|null */
    private function prioridadEstudiante(int $escuela, int $periodo, int $estudiante): ?array
    {
        $niveles = DB::table(CorteSat::EVALUACIONES.' as ev')
            ->join(CorteSat::CRITERIOS.' as cr', 'cr.id', '=', 'ev.id_criterio')
            ->where('cr.id_escuela', $escuela)
            ->where('cr.id_periodo', $periodo)
            ->where('ev.id_estudiante', $estudiante)
            ->pluck('ev.nivel');

        $abiertas = DB::table(CorteSat::ALERTAS)
            ->where('id_estudiante', $estudiante)
            ->where('id_periodo', $periodo)
            ->where('estado', 'Abierta')
            ->pluck('senal');

        $casoPendiente = DB::table(ExpedienteLongitudinalService::CASOS)
            ->where('id_estudiante', $estudiante)
            ->where('id_escuela', $escuela)
            ->where('id_periodo', $periodo)
            ->whereIn('estado', ['Pendiente de canalización', 'Revisión requerida'])
            ->exists();

        if ($niveles->contains('NEGRA') || $abiertas->contains('CRITICA')) {
            return ['orden' => 0, 'etiqueta' => 'NEGRA'];
        }
        if ($niveles->contains('ROJA')) {
            return ['orden' => 1, 'etiqueta' => 'ROJA'];
        }
        if ($niveles->contains('AMARILLA') || $abiertas->isNotEmpty() || $casoPendiente) {
            return ['orden' => 2, 'etiqueta' => 'AMARILLA'];
        }

        return null;
    }
}
