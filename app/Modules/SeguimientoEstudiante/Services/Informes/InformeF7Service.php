<?php

namespace App\Modules\SeguimientoEstudiante\Services\Informes;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\DerivacionBienestarService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\SeguimientoIndividualService;
use App\Shared\Services\Integraciones\CalidadParaSeguimiento;
use App\Shared\Services\Integraciones\HorariosParaSeguimiento;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InformeF7Service
{
    public const TABLA = 'seguimiento_estudiante.informe_f7';

    public const CONSOLIDADOS = 'seguimiento_estudiante.informe_f7_consolidado';

    public function __construct(
        private readonly AsignacionTutoriaService $asignaciones,
        private readonly HorariosParaSeguimiento $horarios,
        private readonly CalidadParaSeguimiento $calidad,
    ) {}

    /**
     * Calcula los conteos objetivos de actividad sin proyectar texto de observaciones privadas.
     *
     * @return array{conteos:array<string,int>,desde:string,hasta:string,huella:string}
     */
    public function fuenteEvidencia(int $docenteId, int $escuela, int $periodo, string $tipo, string $desde, string $hasta): array
    {
        if (! in_array($tipo, ['Tutoria', 'Consejeria'], true)) {
            throw ValidationException::withMessages(['tipo' => 'Tipo F7 inválido.']);
        }
        $inicio = CarbonImmutable::parse($desde, 'America/Lima')->startOfDay()->toIso8601String();
        $fin = CarbonImmutable::parse($hasta, 'America/Lima')->endOfDay()->toIso8601String();

        if ($tipo === 'Tutoria') {
            $base = DB::table('seguimiento_estudiante.atencion as a')
                ->join('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
                ->join('seguimiento_estudiante.solicitud_estudiante as s', 's.id_solicitud', '=', 'a.id_solicitud')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 's.id_estudiante')
                ->where('ta.id_docente', $docenteId)
                ->where('ta.id_periodo', $periodo)
                ->where('e.id_escuela', $escuela)
                ->where('a.fecha_hora', '>=', $inicio)
                ->where('a.fecha_hora', '<=', $fin);

            $atendidas = (clone $base)->where('a.resultado', 'ATENDIDA')->count();
            $inasistencias = (clone $base)->where('a.resultado', 'INASISTENCIA')->count();
            $noRealizadas = (clone $base)->where('a.resultado', 'NO_REALIZADA')->count();
            $canceladas = DB::table('seguimiento_estudiante.atencion_evento as ev')
                ->join('seguimiento_estudiante.atencion as a', 'a.id_atencion', '=', 'ev.id_atencion')
                ->join('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 'ta.id_estudiante')
                ->where('ta.id_docente', $docenteId)
                ->where('ta.id_periodo', $periodo)
                ->where('e.id_escuela', $escuela)
                ->where('ev.tipo', 'cancelacion')
                ->where('ev.registrado_en', '>=', $inicio)
                ->where('ev.registrado_en', '<=', $fin)
                ->count();
            $estudiantesCubiertos = (clone $base)->where('a.resultado', 'ATENDIDA')->distinct()->count('s.id_estudiante');

            $seguimientos = DB::table(SeguimientoIndividualService::TABLA.' as seg')
                ->join('seguimiento_estudiante.atencion as a', 'a.id_atencion', '=', 'seg.id_atencion_origen')
                ->join('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 'seg.id_estudiante')
                ->where('ta.id_docente', $docenteId)
                ->where('seg.id_periodo', $periodo)
                ->where('e.id_escuela', $escuela)
                ->where('seg.creado_en', '>=', $inicio)
                ->where('seg.creado_en', '<=', $fin)
                ->count();

            $derivaciones = DB::table(DerivacionBienestarService::TABLA.' as der')
                ->join('seguimiento_estudiante.atencion as a', 'a.id_atencion', '=', 'der.id_atencion')
                ->join('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
                ->where('ta.id_docente', $docenteId)
                ->where('der.id_escuela', $escuela)
                ->where('der.id_periodo', $periodo)
                ->where('der.fecha_remision', '>=', $inicio)
                ->where('der.fecha_remision', '<=', $fin)
                ->count();

            $conteos = [
                'atendidas' => $atendidas,
                'inasistencias' => $inasistencias,
                'no_realizadas' => $noRealizadas,
                'canceladas' => $canceladas,
                'seguimientos' => $seguimientos,
                'derivaciones' => $derivaciones,
                'estudiantes' => $estudiantesCubiertos,
                'grupales' => 0,
            ];
        } else {
            $base = DB::table('seguimiento_estudiante.atencion as a')
                ->join('seguimiento_estudiante.solicitud_estudiante as s', 's.id_solicitud', '=', 'a.id_solicitud')
                ->join('core.estudiante as e', 'e.id_estudiante', '=', 's.id_estudiante')
                ->where('a.id_docente_consejero', $docenteId)
                ->where('s.id_periodo', $periodo)
                ->where('e.id_escuela', $escuela)
                ->where('s.tipo', 'Consejeria')
                ->where('a.fecha_hora', '>=', $inicio)
                ->where('a.fecha_hora', '<=', $fin);

            $atendidas = (clone $base)->whereIn('a.resultado', ['ATENDIDA', 'NUEVA_CONSEJERIA', 'REMITIR_TUTORIA'])->count();
            $inasistencias = (clone $base)->where('a.resultado', 'INASISTENCIA')->count();
            $noRealizadas = (clone $base)->where('a.resultado', 'NO_REALIZADA')->count();
            $estudiantesCubiertos = (clone $base)->whereIn('a.resultado', ['ATENDIDA', 'NUEVA_CONSEJERIA', 'REMITIR_TUTORIA'])
                ->distinct()->count('s.id_estudiante');
            $grupales = DB::table('seguimiento_estudiante.consejeria_grupal')
                ->where('id_docente', $docenteId)
                ->where('id_escuela', $escuela)
                ->where('id_periodo', $periodo)
                ->whereIn('estado', ['Programada', 'Realizada'])
                ->where('fecha_hora', '>=', $inicio)
                ->where('fecha_hora', '<=', $fin)
                ->count();

            $conteos = [
                'atendidas' => $atendidas,
                'inasistencias' => $inasistencias,
                'no_realizadas' => $noRealizadas,
                'canceladas' => 0,
                'seguimientos' => 0,
                'derivaciones' => 0,
                'estudiantes' => $estudiantesCubiertos,
                'grupales' => $grupales,
            ];
        }

        $huella = hash('sha256', json_encode([$tipo, $docenteId, $escuela, $periodo, $desde, $hasta, $conteos], JSON_THROW_ON_ERROR));

        return compact('conteos', 'desde', 'hasta', 'huella');
    }

    /** @param array<string, mixed> $datos */
    public function guardar(User $actor, int $persona, int $escuela, int $periodo, string $tipo, array $datos, bool $presentar = false): int
    {
        return DB::transaction(function () use ($actor, $persona, $escuela, $periodo, $tipo, $datos, $presentar): int {
            $docente = DB::table('core.docente')->where(['id_persona' => $persona, 'estado' => 'Activo'])->first(['id_docente']);
            throw_if($docente === null, ModelNotFoundException::class);

            $habilitado = $tipo === 'Tutoria'
                ? DB::table('seguimiento_estudiante.tutor_habilitado')->where([
                    'id_docente' => $docente->id_docente, 'id_escuela' => $escuela, 'id_periodo' => $periodo,
                ])->exists()
                    || DB::table('seguimiento_estudiante.tutor_asignacion as ta')
                        ->join('core.estudiante as e', 'e.id_estudiante', '=', 'ta.id_estudiante')
                        ->where(['ta.id_docente' => $docente->id_docente, 'ta.id_periodo' => $periodo, 'e.id_escuela' => $escuela])
                        ->exists()
                : $this->horarios->seccionesTeoriaConfirmadas($persona)
                    ?->where('id_escuela', $escuela)->where('id_periodo', $periodo)->isNotEmpty();

            if (! $habilitado) {
                throw ValidationException::withMessages(['tipo' => "No cuentas con actividad habilitada de {$tipo} en esta escuela y período."]);
            }

            $fuente = $this->fuenteEvidencia((int) $docente->id_docente, $escuela, $periodo, $tipo, $datos['fecha_desde'], $datos['fecha_hasta']);
            if ($presentar && ! empty($datos['huella_esperada']) && $datos['huella_esperada'] !== $fuente['huella']) {
                throw ValidationException::withMessages(['huella' => 'Las evidencias del período cambiaron. Actualiza la vista previa antes de presentar el F7.']);
            }

            $ultimo = DB::table(self::TABLA)->where([
                'tipo' => $tipo, 'id_escuela' => $escuela, 'id_periodo' => $periodo, 'id_docente' => $docente->id_docente,
            ])->orderByDesc('version')->lockForUpdate()->first();

            $payloadTexto = [
                'antecedentes' => $datos['antecedentes'] ?? null,
                'objetivos' => $datos['objetivos'] ?? null,
                'resultados' => $datos['resultados'] ?? null,
                'conclusiones' => $datos['conclusiones'] ?? null,
                'recomendaciones' => $datos['recomendaciones'] ?? null,
            ];

            if ($presentar) {
                foreach (['antecedentes', 'objetivos', 'resultados', 'conclusiones'] as $req) {
                    if (trim((string) ($payloadTexto[$req] ?? '')) === '') {
                        throw ValidationException::withMessages([$req => "El campo {$req} es obligatorio para presentar el F7."]);
                    }
                }
            }

            if ($ultimo !== null && $ultimo->estado === 'Borrador') {
                DB::table(self::TABLA)->where('id', $ultimo->id)->update($payloadTexto + [
                    'fecha_desde' => $datos['fecha_desde'],
                    'fecha_hasta' => $datos['fecha_hasta'],
                    'conteos_json' => json_encode($fuente['conteos'], JSON_THROW_ON_ERROR),
                    'huella' => $fuente['huella'],
                    'estado' => $presentar ? 'Presentado' : 'Borrador',
                    'presentado_en' => $presentar ? now() : null,
                    'actualizado_en' => now(),
                ]);

                return (int) $ultimo->id;
            }

            $version = ($ultimo?->version ?? 0) + 1;

            return (int) DB::table(self::TABLA)->insertGetId($payloadTexto + [
                'tipo' => $tipo,
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'id_docente' => $docente->id_docente,
                'id_persona' => $persona,
                'fecha_desde' => $datos['fecha_desde'],
                'fecha_hasta' => $datos['fecha_hasta'],
                'version' => $version,
                'conteos_json' => json_encode($fuente['conteos'], JSON_THROW_ON_ERROR),
                'huella' => $fuente['huella'],
                'estado' => $presentar ? 'Presentado' : 'Borrador',
                'presentado_en' => $presentar ? now() : null,
                'creado_por' => $actor->getKey(),
            ]);
        });
    }

    public function revisar(User $actor, int $personaRevisor, int $informeId, string $decision, ?string $observacion = null): void
    {
        if (! in_array($decision, ['Recibido', 'Observado'], true)) {
            throw ValidationException::withMessages(['decision' => 'Decisión de revisión inválida.']);
        }
        if ($decision === 'Observado' && trim((string) $observacion) === '') {
            throw ValidationException::withMessages(['observacion' => 'Indica el motivo al observar un informe F7.']);
        }

        DB::transaction(function () use ($actor, $personaRevisor, $informeId, $decision, $observacion): void {
            $inf = DB::table(self::TABLA)->where('id', $informeId)->lockForUpdate()->first();
            throw_if($inf === null, ModelNotFoundException::class);

            if ($inf->tipo === 'Tutoria') {
                $esCoord = $this->asignaciones->ambitos($personaRevisor)
                    ->where(['ambito.id_escuela' => $inf->id_escuela, 'ambito.id_periodo' => $inf->id_periodo])->exists();
                throw_if(! $esCoord, ModelNotFoundException::class);
            } elseif (! $actor->hasRole('director_escuela')) {
                // Consejería F7 se revisa directo por Dirección de Escuela sin Coordinación.
                throw ValidationException::withMessages(['decision' => 'Solo Dirección de Escuela revisa los F7 de Consejería.']);
            }

            if ($inf->estado !== 'Presentado') {
                throw ValidationException::withMessages(['estado' => 'Solo se pueden revisar informes F7 en estado Presentado.']);
            }

            DB::table(self::TABLA)->where('id', $informeId)->update([
                'estado' => $decision,
                'observacion_revision' => $observacion,
                'revisado_por' => $actor->getKey(),
                'revisado_en' => now(),
                'actualizado_en' => now(),
            ]);
        });
    }

    /**
     * Consolida únicamente informes en estado Recibido (excluyendo Borrador/Observado) y,
     * si se solicita mejora, crea el plan/acción directamente en `calidad.plan_mejora`.
     *
     * @param  ?array{titulo:string,descripcion:string,hallazgo:string,accion_descripcion:string,fecha_limite:string,id_user_responsable:int,codigo_indicador?:string}  $mejora
     */
    public function consolidar(User $actor, int $personaActor, int $escuela, int $periodo, string $tipo = 'General', ?array $mejora = null): object
    {
        return DB::transaction(function () use ($actor, $personaActor, $escuela, $periodo, $tipo, $mejora): object {
            if ($tipo === 'Tutoria') {
                $esCoord = $this->asignaciones->ambitos($personaActor)
                    ->where(['ambito.id_escuela' => $escuela, 'ambito.id_periodo' => $periodo])->exists();
                throw_if(! $esCoord, ModelNotFoundException::class);
            } elseif (! $actor->hasRole('director_escuela')) {
                throw ValidationException::withMessages(['tipo' => 'Solo Dirección consolida reportes generales o de Consejería.']);
            }

            $recibidos = DB::table(self::TABLA)
                ->where(['id_escuela' => $escuela, 'id_periodo' => $periodo, 'estado' => 'Recibido'])
                ->when($tipo !== 'General', fn ($q) => $q->where('tipo', $tipo))
                ->orderBy('id')
                ->get();

            if ($recibidos->isEmpty()) {
                throw ValidationException::withMessages(['consolidado' => 'No hay informes F7 en estado Recibido para consolidar.']);
            }

            $totales = [
                'informes' => $recibidos->count(),
                'atendidas' => 0,
                'inasistencias' => 0,
                'no_realizadas' => 0,
                'canceladas' => 0,
                'seguimientos' => 0,
                'derivaciones' => 0,
                'estudiantes' => 0,
                'grupales' => 0,
            ];
            $ids = [];
            foreach ($recibidos as $inf) {
                $ids[] = (int) $inf->id;
                $c = json_decode((string) $inf->conteos_json, true, 512, JSON_THROW_ON_ERROR);
                foreach (['atendidas', 'inasistencias', 'no_realizadas', 'canceladas', 'seguimientos', 'derivaciones', 'estudiantes', 'grupales'] as $k) {
                    $totales[$k] += (int) ($c[$k] ?? 0);
                }
            }

            $planMejoraId = null;
            if ($mejora !== null) {
                $plan = $this->calidad->proponerMejora($mejora + ['id_periodo' => $periodo], $actor->getKey());
                $planMejoraId = $plan['id_plan_mejora'];
            }

            $ultimaVer = (int) (DB::table(self::CONSOLIDADOS)
                ->where(['tipo' => $tipo, 'id_escuela' => $escuela, 'id_periodo' => $periodo])
                ->orderByDesc('version')->lockForUpdate()->value('version') ?? 0);

            $huella = hash('sha256', json_encode([$tipo, $ids, $totales], JSON_THROW_ON_ERROR));
            $id = (int) DB::table(self::CONSOLIDADOS)->insertGetId([
                'tipo' => $tipo,
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'version' => $ultimaVer + 1,
                'informes_ids' => json_encode($ids, JSON_THROW_ON_ERROR),
                'resumen_json' => json_encode($totales, JSON_THROW_ON_ERROR),
                'huella' => $huella,
                'id_plan_mejora' => $planMejoraId,
                'emitido_por' => $actor->getKey(),
            ]);

            return DB::table(self::CONSOLIDADOS)->where('id', $id)->first();
        });
    }
}
