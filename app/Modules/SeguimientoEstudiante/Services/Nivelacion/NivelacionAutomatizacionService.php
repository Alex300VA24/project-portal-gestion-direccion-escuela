<?php

namespace App\Modules\SeguimientoEstudiante\Services\Nivelacion;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AvisoTutoriaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class NivelacionAutomatizacionService
{
    public const PROGRAMAS = 'seguimiento_estudiante.programa_nivelacion';

    public const GRUPOS = 'seguimiento_estudiante.nivelacion_grupo';

    public const PARTICIPANTES = 'seguimiento_estudiante.nivelacion_participante';

    public const SESIONES = 'seguimiento_estudiante.nivelacion_sesion';

    public const CRITERIOS_EVAL = 'seguimiento_estudiante.nivelacion_criterio_evaluacion';

    public const DIAGNOSTICOS = 'seguimiento_estudiante.nivelacion_diagnostico';

    public function __construct(
        private readonly AsignacionTutoriaService $asignaciones,
        private readonly CriteriosNivelacionService $criterios,
        private readonly AvisoTutoriaService $avisos,
    ) {}

    /** @param array<string, mixed> $datos */
    public function crearPrograma(User $actor, int $persona, int $escuela, int $periodo, array $datos): int
    {
        return DB::transaction(function () use ($actor, $persona, $escuela, $periodo, $datos): int {
            $this->exigirAmbito($persona, $escuela, $periodo);
            $config = $this->criterios->configuracion($escuela);

            return (int) DB::table(self::PROGRAMAS)->insertGetId([
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'id_dimension' => (int) $datos['id_dimension'],
                'nombre' => (string) $datos['nombre'],
                'descripcion' => $datos['descripcion'] ?? null,
                'fecha_inicio' => (string) $datos['fecha_inicio'],
                'fecha_fin' => (string) $datos['fecha_fin'],
                'estado' => 'Planificado',
                'meta_eficacia' => isset($datos['meta_eficacia']) ? (float) $datos['meta_eficacia'] : (float) $config->meta_eficacia_defecto,
                'escala_min' => isset($datos['escala_min']) ? (float) $datos['escala_min'] : 0,
                'escala_max' => isset($datos['escala_max']) ? (float) $datos['escala_max'] : 20,
                'umbral_aprobatorio' => isset($datos['umbral_aprobatorio']) ? (float) $datos['umbral_aprobatorio'] : 11,
                'referencia_aprobacion' => $datos['referencia_aprobacion'] ?? null,
                'creado_por' => $actor->getKey(),
            ], 'id_programa');
        });
    }

    public function agregarGrupo(int $persona, int $programaId, string $codigo, int $docenteId, ?int $capacidad = null): int
    {
        return DB::transaction(function () use ($persona, $programaId, $codigo, $docenteId, $capacidad): int {
            $programa = DB::table(self::PROGRAMAS)->where('id_programa', $programaId)->lockForUpdate()->first();
            throw_if($programa === null, ModelNotFoundException::class);
            $this->exigirAmbito($persona, (int) $programa->id_escuela, (int) $programa->id_periodo);

            $docenteActivo = DB::table('core.docente')->where(['id_docente' => $docenteId, 'estado' => 'Activo'])->exists();
            if (! $docenteActivo) {
                throw ValidationException::withMessages(['id_docente' => 'El docente seleccionado debe estar activo.']);
            }

            return (int) DB::table(self::GRUPOS)->insertGetId([
                'id_programa' => $programaId,
                'codigo' => $codigo,
                'id_docente' => $docenteId,
                'capacidad' => $capacidad,
            ], 'id_grupo');
        });
    }

    public function agregarSesion(int $persona, int $grupoId, string $fecha, string $tema, ?int $ambienteId = null): int
    {
        return DB::transaction(function () use ($persona, $grupoId, $fecha, $tema, $ambienteId): int {
            $grupo = DB::table(self::GRUPOS.' as g')
                ->join(self::PROGRAMAS.' as p', 'p.id_programa', '=', 'g.id_programa')
                ->where('g.id_grupo', $grupoId)
                ->first(['g.id_grupo', 'p.id_escuela', 'p.id_periodo', 'p.fecha_inicio', 'p.fecha_fin']);
            throw_if($grupo === null, ModelNotFoundException::class);
            $this->exigirAmbito($persona, (int) $grupo->id_escuela, (int) $grupo->id_periodo);

            if ($fecha < $grupo->fecha_inicio || $fecha > $grupo->fecha_fin) {
                throw ValidationException::withMessages(['fecha' => 'La sesión debe estar dentro de las fechas del programa.']);
            }

            return (int) DB::table(self::SESIONES)->insertGetId([
                'id_grupo' => $grupoId,
                'fecha' => $fecha,
                'tema' => $tema,
                'id_ambiente' => $ambienteId,
            ], 'id_sesion');
        });
    }

    /** @param list<array{nombre:string,peso:float}> $criteriosEval */
    public function definirCriteriosEvaluacion(int $persona, int $programaId, array $criteriosEval): void
    {
        DB::transaction(function () use ($persona, $programaId, $criteriosEval): void {
            $programa = DB::table(self::PROGRAMAS)->where('id_programa', $programaId)->lockForUpdate()->first();
            throw_if($programa === null, ModelNotFoundException::class);
            $this->exigirAmbito($persona, (int) $programa->id_escuela, (int) $programa->id_periodo);

            if ($programa->publicado_en !== null) {
                throw ValidationException::withMessages(['criterios' => 'No se pueden redefinir criterios en un programa ya publicado.']);
            }

            $suma = round(collect($criteriosEval)->sum(fn (array $c) => (float) $c['peso']), 2);
            if ($criteriosEval === [] || abs($suma - 100.0) > 0.01) {
                throw ValidationException::withMessages(['criterios' => 'Los criterios de evaluación deben sumar exactamente 100%.']);
            }

            DB::table(self::CRITERIOS_EVAL)->where('id_programa', $programaId)->delete();
            foreach ($criteriosEval as $crit) {
                DB::table(self::CRITERIOS_EVAL)->insert([
                    'id_programa' => $programaId,
                    'nombre' => (string) $crit['nombre'],
                    'peso' => (float) $crit['peso'],
                ]);
            }
        });
    }

    public function publicarPrograma(int $persona, int $programaId, ?int $escuelaEsperada = null, ?int $periodoEsperado = null): array
    {
        return DB::transaction(function () use ($persona, $programaId, $escuelaEsperada, $periodoEsperado): array {
            $programa = DB::table(self::PROGRAMAS)->where('id_programa', $programaId)->lockForUpdate()->first();
            throw_if(
                $programa === null
                || ($escuelaEsperada !== null && (int) $programa->id_escuela !== $escuelaEsperada)
                || ($periodoEsperado !== null && (int) $programa->id_periodo !== $periodoEsperado),
                ModelNotFoundException::class,
            );
            $this->exigirAmbito($persona, (int) $programa->id_escuela, (int) $programa->id_periodo);

            $grupos = DB::table(self::GRUPOS)->where('id_programa', $programaId)->get();
            if ($grupos->isEmpty()) {
                throw ValidationException::withMessages(['publicar' => 'El programa debe tener al menos un grupo con docente asignado.']);
            }

            foreach ($grupos as $grupo) {
                $docenteOk = DB::table('core.docente')->where(['id_docente' => $grupo->id_docente, 'estado' => 'Activo'])->exists();
                if (! $docenteOk) {
                    throw ValidationException::withMessages(['publicar' => "El grupo {$grupo->codigo} no tiene docente activo."]);
                }
                $tieneSesiones = DB::table(self::SESIONES)->where('id_grupo', $grupo->id_grupo)->exists();
                if (! $tieneSesiones) {
                    throw ValidationException::withMessages(['publicar' => "El grupo {$grupo->codigo} no tiene sesiones programadas."]);
                }
            }

            $sumaPesos = (float) DB::table(self::CRITERIOS_EVAL)->where('id_programa', $programaId)->sum('peso');
            if (abs(round($sumaPesos, 2) - 100.0) > 0.01) {
                throw ValidationException::withMessages(['publicar' => 'Define criterios de evaluación que sumen 100% antes de publicar.']);
            }

            $actualizacion = ['estado' => 'Publicado'];
            if ($programa->publicado_en === null) {
                $actualizacion['publicado_en'] = $this->ahora();
            }
            DB::table(self::PROGRAMAS)->where('id_programa', $programaId)->update($actualizacion);

            return $this->conciliarAmbito((int) $programa->id_escuela, (int) $programa->id_periodo);
        });
    }

    /**
     * Inscribe automáticamente una sola vez a ingresantes confirmados con nivel BAJO (OBLIGATORIO).
     * Los niveles INTERMEDIO (VOLUNTARIO) permanecen como opcionales sin inscripción automática.
     *
     * @return array{inscritos:int,pendientes:int}
     */
    public function conciliarAmbito(int $escuela, int $periodo): array
    {
        return DB::transaction(function () use ($escuela, $periodo): array {
            $pendientes = DB::table(self::DIAGNOSTICOS.' as diag')
                ->join(CriteriosNivelacionService::CRITERIOS.' as crit', 'crit.id', '=', 'diag.id_criterio')
                ->join('seguimiento_estudiante.perfil_ingreso as perfil', 'perfil.id_estudiante', '=', 'diag.id_estudiante')
                ->join(PerfilIngresoF1Service::REVISIONES.' as rev', 'rev.id', '=', 'diag.id_perfil_revision')
                ->join('core.estudiante as est', 'est.id_estudiante', '=', 'diag.id_estudiante')
                ->where('crit.id_escuela', $escuela)
                ->where('crit.id_periodo', $periodo)
                ->where('diag.activo', true)
                ->where('diag.nivel', 'BAJO')
                ->where('diag.obligatoriedad', 'OBLIGATORIO')
                ->where('perfil.estado', 'Confirmado')
                ->where('rev.alcance', 'INGRESANTE')
                ->where('est.estado', 'Activo')
                ->orderBy('diag.id')
                ->lock('for update of diag')
                ->get(['diag.*', 'crit.id_dimension', 'est.id_persona']);

            $inscritos = 0;
            $sinCupo = 0;

            foreach ($pendientes as $diag) {
                $yaInscrito = DB::table(self::PARTICIPANTES.' as p')
                    ->join(self::GRUPOS.' as g', 'g.id_grupo', '=', 'p.id_grupo')
                    ->join(self::PROGRAMAS.' as pr', 'pr.id_programa', '=', 'g.id_programa')
                    ->where('p.id_estudiante', $diag->id_estudiante)
                    ->where('pr.id_escuela', $escuela)
                    ->where('pr.id_periodo', $periodo)
                    ->where('pr.id_dimension', $diag->id_dimension)
                    ->whereIn('p.estado', ['Inscrito', 'En curso', 'Finalizado', 'Aprobado'])
                    ->value('p.id_participante');

                if ($yaInscrito !== null) {
                    if ((int) ($diag->id_participante ?? 0) !== (int) $yaInscrito || $diag->estado_ubicacion !== 'INSCRITO') {
                        DB::table(self::DIAGNOSTICOS)->where('id', $diag->id)->update([
                            'id_participante' => $yaInscrito,
                            'estado_ubicacion' => 'INSCRITO',
                            'actualizado_en' => $this->ahora(),
                        ]);
                    }

                    continue;
                }

                $grupo = $this->grupoCompatibleDisponible($escuela, $periodo, (int) $diag->id_dimension);
                if ($grupo === null) {
                    DB::table(self::DIAGNOSTICOS)->where('id', $diag->id)->update([
                        'estado_ubicacion' => 'PENDIENTE_OFERTA',
                        'actualizado_en' => $this->ahora(),
                    ]);
                    $sinCupo++;

                    continue;
                }

                $ahora = $this->ahora();
                $partId = (int) DB::table(self::PARTICIPANTES)->insertGetId([
                    'id_grupo' => $grupo->id_grupo,
                    'id_estudiante' => $diag->id_estudiante,
                    'estado' => 'Inscrito',
                    'origen' => 'AUTOMATICA',
                    'asignado_en' => $ahora,
                ], 'id_participante');

                DB::table(self::DIAGNOSTICOS)->where('id', $diag->id)->update([
                    'id_participante' => $partId,
                    'estado_ubicacion' => 'INSCRITO',
                    'actualizado_en' => $ahora,
                ]);

                if ($diag->id_persona !== null) {
                    $this->avisos->avisar(
                        (int) $diag->id_persona,
                        'Fuiste inscrito automáticamente en Nivelación obligatoria (grupo '.$grupo->codigo.').',
                    );
                }

                $inscritos++;
            }

            return ['inscritos' => $inscritos, 'pendientes' => $sinCupo];
        });
    }

    public function inscribirVoluntario(int $persona, int $estudianteId, int $grupoId): int
    {
        return DB::transaction(function () use ($persona, $estudianteId, $grupoId): int {
            $ahora = $this->ahora();
            $grupo = DB::table(self::GRUPOS.' as g')
                ->join(self::PROGRAMAS.' as p', 'p.id_programa', '=', 'g.id_programa')
                ->where('g.id_grupo', $grupoId)
                ->whereNotNull('p.publicado_en')
                ->where('p.publicado_en', '<=', $ahora)
                ->whereIn('p.estado', ['Publicado', 'En ejecución', 'PUBLICADO', 'EN_EJECUCION'])
                ->lock('for update of g')
                ->first(['g.*', 'p.id_escuela', 'p.id_periodo', 'p.id_dimension']);
            throw_if($grupo === null, ModelNotFoundException::class);

            $est = DB::table('core.estudiante')->where('id_estudiante', $estudianteId)->first(['id_persona', 'id_escuela', 'estado']);
            throw_if($est === null || $est->estado !== 'Activo', ModelNotFoundException::class);

            $esPropio = (int) $est->id_persona === $persona;
            $esCoord = $this->asignaciones->ambitos($persona)
                ->where('ambito.id_escuela', $grupo->id_escuela)
                ->where('ambito.id_periodo', $grupo->id_periodo)
                ->exists();
            if (! $esPropio && ! $esCoord) {
                throw ValidationException::withMessages(['grupo' => 'No estás autorizado para registrar esta inscripción voluntaria.']);
            }
            if ((int) $est->id_escuela !== (int) $grupo->id_escuela) {
                throw ValidationException::withMessages(['grupo' => 'La oferta no corresponde a la escuela del estudiante.']);
            }

            $diag = DB::table(self::DIAGNOSTICOS.' as d')
                ->join(CriteriosNivelacionService::CRITERIOS.' as c', 'c.id', '=', 'd.id_criterio')
                ->where('d.id_estudiante', $estudianteId)
                ->where('c.id_escuela', $grupo->id_escuela)
                ->where('c.id_periodo', $grupo->id_periodo)
                ->where('c.id_dimension', $grupo->id_dimension)
                ->where('d.activo', true)
                ->first(['d.id', 'd.nivel', 'd.obligatoriedad']);

            if ($diag === null || $diag->nivel !== 'INTERMEDIO') {
                throw ValidationException::withMessages(['grupo' => 'La inscripción voluntaria aplica a diagnósticos de nivel INTERMEDIO confirmados.']);
            }

            $existente = DB::table(self::PARTICIPANTES)->where(['id_grupo' => $grupoId, 'id_estudiante' => $estudianteId])->value('id_participante');
            if ($existente !== null) {
                return (int) $existente;
            }

            $yaEnDimension = DB::table(self::PARTICIPANTES.' as p')
                ->join(self::GRUPOS.' as g', 'g.id_grupo', '=', 'p.id_grupo')
                ->join(self::PROGRAMAS.' as pr', 'pr.id_programa', '=', 'g.id_programa')
                ->where('p.id_estudiante', $estudianteId)
                ->where('pr.id_escuela', $grupo->id_escuela)
                ->where('pr.id_periodo', $grupo->id_periodo)
                ->where('pr.id_dimension', $grupo->id_dimension)
                ->whereIn('p.estado', ['Inscrito', 'En curso', 'Finalizado', 'Aprobado'])
                ->exists();
            if ($yaEnDimension) {
                throw ValidationException::withMessages(['grupo' => 'El estudiante ya cuenta con inscripción vigente en esta dimensión de nivelación.']);
            }

            if ($grupo->capacidad !== null) {
                $ocupados = DB::table(self::PARTICIPANTES)->where('id_grupo', $grupoId)->count();
                if ($ocupados >= (int) $grupo->capacidad) {
                    throw ValidationException::withMessages(['grupo' => 'El grupo seleccionado no tiene cupos disponibles.']);
                }
            }

            $partId = (int) DB::table(self::PARTICIPANTES)->insertGetId([
                'id_grupo' => $grupoId,
                'id_estudiante' => $estudianteId,
                'estado' => 'Inscrito',
                'origen' => 'VOLUNTARIA',
                'asignado_en' => $ahora,
            ], 'id_participante');

            DB::table(self::DIAGNOSTICOS)->where('id', $diag->id)->update([
                'id_participante' => $partId,
                'estado_ubicacion' => 'INSCRITO',
                'actualizado_en' => $ahora,
            ]);

            return $partId;
        });
    }

    public function conciliarProgramado(): int
    {
        $hoy = now('America/Lima')->toDateString();
        $ambitos = DB::table('seguimiento_estudiante.coordinacion_ambito as ca')
            ->join('core.periodo_academico as p', 'p.id_periodo', '=', 'ca.id_periodo')
            ->where('p.estado', 'Activo')
            ->where('p.fecha_inicio', '<=', $hoy)
            ->where('p.fecha_fin', '>=', $hoy)
            ->distinct()
            ->get(['ca.id_escuela', 'ca.id_periodo']);

        $total = 0;
        foreach ($ambitos as $a) {
            $res = $this->conciliarAmbito((int) $a->id_escuela, (int) $a->id_periodo);
            $total += $res['inscritos'];
        }

        return $total;
    }

    private function grupoCompatibleDisponible(int $escuela, int $periodo, int $dimension): ?object
    {
        $ahora = $this->ahora();
        $grupos = DB::table(self::GRUPOS.' as g')
            ->join(self::PROGRAMAS.' as p', 'p.id_programa', '=', 'g.id_programa')
            ->where('p.id_escuela', $escuela)
            ->where('p.id_periodo', $periodo)
            ->where('p.id_dimension', $dimension)
            ->whereNotNull('p.publicado_en')
            ->where('p.publicado_en', '<=', $ahora)
            ->whereIn('p.estado', ['Publicado', 'En ejecución'])
            ->orderBy('p.id_programa')
            ->orderBy('g.id_grupo')
            ->lock('for update of g')
            ->get(['g.id_grupo', 'g.codigo', 'g.capacidad']);

        foreach ($grupos as $g) {
            if ($g->capacidad === null) {
                return $g;
            }
            $ocupados = DB::table(self::PARTICIPANTES)->where('id_grupo', $g->id_grupo)->count();
            if ($ocupados < (int) $g->capacidad) {
                return $g;
            }
        }

        return null;
    }

    private function ahora(): string
    {
        return now('America/Lima')->toIso8601String();
    }

    private function exigirAmbito(int $persona, int $escuela, int $periodo): void
    {
        $existe = $this->asignaciones->ambitos($persona)
            ->where('ambito.id_escuela', $escuela)
            ->where('ambito.id_periodo', $periodo)
            ->exists();
        throw_if(! $existe, ModelNotFoundException::class);
    }
}
