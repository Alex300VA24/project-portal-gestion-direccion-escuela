<?php

namespace App\Modules\SeguimientoEstudiante\Services\Consejeria;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\SolicitudTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AvisoTutoriaService;
use App\Shared\Services\Integraciones\HorariosParaSeguimiento;
use App\Shared\Services\Integraciones\MatriculasParaRecepcion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ConsejeriaService
{
    private const SOLICITUDES = 'seguimiento_estudiante.solicitud_estudiante';

    private const ATENCIONES = 'seguimiento_estudiante.atencion';

    private const FICHAS = 'seguimiento_estudiante.ficha_f5';

    private const GRUPALES = 'seguimiento_estudiante.consejeria_grupal';

    public function __construct(
        private readonly HorariosParaSeguimiento $horarios,
        private readonly MatriculasParaRecepcion $matriculas,
        private readonly AgendaConsejeriaService $agenda,
        private readonly ExpedientePolicy $policy,
        private readonly AvisoTutoriaService $avisos,
    ) {}

    public function solicitar(int $estudianteId, int $escuela, int $periodo, int $seccionId, string $motivo, ?int $alertaId = null): int
    {
        return DB::transaction(function () use ($estudianteId, $escuela, $periodo, $seccionId, $motivo, $alertaId): int {
            if (! $this->matriculas->estaMatriculadoEnSeccion($escuela, $periodo, $estudianteId, $seccionId)) {
                throw ValidationException::withMessages(['id_seccion' => 'El estudiante no figura matriculado en la sección indicada.']);
            }

            $abierta = DB::table(self::SOLICITUDES)
                ->where([
                    'id_estudiante' => $estudianteId,
                    'id_periodo' => $periodo,
                    'id_seccion' => $seccionId,
                    'tipo' => 'Consejeria',
                ])
                ->whereIn('estado', ['Pendiente', 'Programada'])
                ->lockForUpdate()
                ->value('id_solicitud');

            if ($abierta !== null) {
                return (int) $abierta;
            }

            return (int) DB::table(self::SOLICITUDES)->insertGetId([
                'id_estudiante' => $estudianteId,
                'id_periodo' => $periodo,
                'id_seccion' => $seccionId,
                'id_alerta' => $alertaId,
                'tipo' => 'Consejeria',
                'clave_envio' => (string) Str::uuid(),
                'asunto' => 'Consejería académica de sección',
                'descripcion' => $motivo,
                'estado' => 'Pendiente',
            ], 'id_solicitud');
        });
    }

    public function reservarTurno(int $personaDocente, int $cuentaDocente, int $solicitudId, string $fechaHoraIso): int
    {
        return DB::transaction(function () use ($personaDocente, $cuentaDocente, $solicitudId, $fechaHoraIso): int {
            SolicitudTutoriaService::bloquearAgenda();
            $docente = DB::table('core.docente')->where('id_persona', $personaDocente)->where('estado', 'Activo')->first(['id_docente']);
            throw_if($docente === null, ModelNotFoundException::class);

            $solicitud = DB::table(self::SOLICITUDES)->where('id_solicitud', $solicitudId)
                ->where('tipo', 'Consejeria')->lockForUpdate()->first();
            throw_if($solicitud === null, ModelNotFoundException::class);

            if ($solicitud->estado !== 'Pendiente' || $solicitud->id_seccion === null) {
                throw ValidationException::withMessages(['solicitud' => 'La solicitud no está pendiente de programación o no tiene sección asociada.']);
            }

            if (! $this->horarios->esConsejeroDeSeccion((int) $docente->id_docente, (int) $solicitud->id_seccion, (int) $solicitud->id_periodo)) {
                throw ValidationException::withMessages(['solicitud' => 'No tienes carga teórica confirmada vigente para esta sección.']);
            }

            $inicio = CarbonImmutable::parse($fechaHoraIso, 'America/Lima')->setTimezone('America/Lima');
            $agenda = $this->agenda->turnosDisponibles((int) $docente->id_docente, (int) $solicitud->id_periodo, $inicio->toDateString(), 1);
            if (! $agenda['disponible']) {
                throw ValidationException::withMessages(['fecha_hora' => $agenda['motivo'] ?? 'Agenda horaria no disponible.']);
            }

            $turno = collect($agenda['turnos'])->first(fn (array $t) => $t['fecha_hora'] === $inicio->format('Y-m-d\TH:i'));
            if ($turno === null) {
                throw ValidationException::withMessages(['fecha_hora' => 'El turno seleccionado ya no está disponible o se cruza con otra reserva o clase.']);
            }

            $this->agenda->validarIntervaloPeriodoYHorarios(
                (int) $docente->id_docente,
                (int) $solicitud->id_periodo,
                $inicio,
                (int) $turno['duracion'],
                true,
                $personaDocente,
            );
            $this->agenda->verificarSinCruceAgenda(
                (int) $docente->id_docente,
                $inicio,
                (int) $turno['duracion'],
                [(int) $solicitud->id_estudiante],
            );

            $tipoAtencion = $this->tipoConsejeriaId();
            $atencionId = (int) DB::table(self::ATENCIONES)->insertGetId([
                'id_asignacion' => null,
                'id_docente_consejero' => $docente->id_docente,
                'id_seccion' => $solicitud->id_seccion,
                'id_tipo_atencion' => $tipoAtencion,
                'id_alerta' => $solicitud->id_alerta,
                'id_solicitud' => $solicitud->id_solicitud,
                'fecha_hora' => $turno['inicio_iso'],
                'duracion_minutos' => $turno['duracion'],
                'modalidad' => $turno['modalidad'],
                'lugar' => $turno['lugar'],
            ], 'id_atencion');

            DB::table('seguimiento_estudiante.atencion_evento')->insert([
                'id_atencion' => $atencionId,
                'id_usuario' => $cuentaDocente,
                'tipo' => 'programacion',
                'fecha_programada' => $turno['inicio_iso'],
                'modalidad' => $turno['modalidad'],
                'duracion_minutos' => $turno['duracion'],
                'lugar' => $turno['lugar'],
                'motivo' => 'Reserva de turno de consejería académica.',
            ]);

            DB::table(self::SOLICITUDES)->where('id_solicitud', $solicitud->id_solicitud)->update([
                'estado' => 'Programada',
                'version' => DB::raw('version + 1'),
            ]);

            $personaEstudiante = DB::table('core.estudiante')->where('id_estudiante', $solicitud->id_estudiante)->value('id_persona');
            if ($personaEstudiante !== null) {
                $this->avisos->avisar((int) $personaEstudiante, 'Se programó tu turno de Consejería académica.');
            }

            return $atencionId;
        });
    }

    /** @param list<int> $solicitudesIds */
    public function previsualizarLote(int $personaDocente, int $periodo, array $solicitudesIds, string $desdeFecha): array
    {
        $docente = DB::table('core.docente')->where('id_persona', $personaDocente)->where('estado', 'Activo')->first(['id_docente']);
        throw_if($docente === null, ModelNotFoundException::class);

        $agenda = $this->agenda->turnosDisponibles((int) $docente->id_docente, $periodo, $desdeFecha, 7);
        $turnos = $agenda['turnos'];
        $propuestas = [];
        $pendientes = [];

        foreach ($solicitudesIds as $solicitudId) {
            $solicitud = DB::table(self::SOLICITUDES)->where('id_solicitud', $solicitudId)->where('tipo', 'Consejeria')->first();
            if ($solicitud === null || $solicitud->estado !== 'Pendiente'
                || ! $this->horarios->esConsejeroDeSeccion((int) $docente->id_docente, (int) $solicitud->id_seccion, $periodo)) {
                $pendientes[] = ['id_solicitud' => $solicitudId, 'motivo' => 'Solicitud no elegible para este consejero.'];

                continue;
            }
            $elegidoIdx = null;
            foreach ($turnos as $idx => $candidato) {
                $iniCand = CarbonImmutable::parse($candidato['fecha_hora'], 'America/Lima');
                if (! $this->agenda->estudianteTieneCruce((int) $solicitud->id_estudiante, $iniCand, (int) $candidato['duracion'])) {
                    $elegidoIdx = $idx;

                    break;
                }
            }
            if ($elegidoIdx === null) {
                $pendientes[] = ['id_solicitud' => $solicitudId, 'motivo' => $agenda['motivo'] ?? 'Sin turnos disponibles compatibles con la agenda del estudiante.'];

                continue;
            }
            $turno = $turnos[$elegidoIdx];
            array_splice($turnos, $elegidoIdx, 1);
            $propuestas[] = ['id_solicitud' => (int) $solicitudId, 'fecha_hora' => $turno['fecha_hora']];
        }

        $firma = hash('sha256', json_encode($propuestas, JSON_THROW_ON_ERROR));

        return compact('propuestas', 'pendientes', 'firma');
    }

    /** @param list<array{id_solicitud:int,fecha_hora:string}> $propuestas */
    public function confirmarLote(int $personaDocente, int $cuentaDocente, array $propuestas): array
    {
        return DB::transaction(function () use ($personaDocente, $cuentaDocente, $propuestas): array {
            SolicitudTutoriaService::bloquearAgenda();
            $creadas = [];
            foreach ($propuestas as $item) {
                $creadas[] = $this->reservarTurno($personaDocente, $cuentaDocente, (int) $item['id_solicitud'], $item['fecha_hora']);
            }

            return $creadas;
        });
    }

    /** @param list<int> $participantes */
    public function programarGrupal(int $personaDocente, int $escuela, int $periodo, int $seccionId, array $participantes, array $datos): int
    {
        $unicos = collect($participantes)->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();

        $id = DB::transaction(function () use ($personaDocente, $escuela, $periodo, $seccionId, $unicos, $datos): int {
            SolicitudTutoriaService::bloquearAgenda();
            $docente = DB::table('core.docente')->where('id_persona', $personaDocente)->where('estado', 'Activo')->first(['id_docente']);
            throw_if($docente === null, ModelNotFoundException::class);

            if (! $this->horarios->esConsejeroDeSeccion((int) $docente->id_docente, $seccionId, $periodo)) {
                throw ValidationException::withMessages(['id_seccion' => 'Solo el docente de teoría de la sección puede programar una consejería grupal.']);
            }

            $inicio = CarbonImmutable::parse($datos['fecha_hora'], 'America/Lima')->setTimezone('America/Lima');
            $agenda = $this->agenda->turnosDisponibles((int) $docente->id_docente, $periodo, $inicio->toDateString(), 1);
            if (! $agenda['disponible']) {
                throw ValidationException::withMessages(['fecha_hora' => $agenda['motivo'] ?? 'Agenda horaria no disponible.']);
            }
            $turno = collect($agenda['turnos'])->first(fn (array $t) => $t['fecha_hora'] === $inicio->format('Y-m-d\TH:i'));
            if ($turno === null) {
                throw ValidationException::withMessages(['fecha_hora' => 'El horario seleccionado no está disponible o se cruza con otra reserva o clase.']);
            }

            $duracion = (int) ($datos['duracion_minutos'] ?? $turno['duracion']);
            if (! $this->agenda->cubreBloqueDisponibilidad((int) $docente->id_docente, $periodo, $inicio, $duracion)) {
                throw ValidationException::withMessages(['duracion_minutos' => 'La duración excede la franja de disponibilidad de consejería.']);
            }

            $this->agenda->validarIntervaloPeriodoYHorarios(
                (int) $docente->id_docente,
                $periodo,
                $inicio,
                $duracion,
                true,
                $personaDocente,
            );

            foreach ($unicos as $estId) {
                if (! $this->matriculas->estaMatriculadoEnSeccion($escuela, $periodo, $estId, $seccionId)) {
                    throw ValidationException::withMessages(['participantes' => 'Todos los participantes deben pertenecer a la sección.']);
                }
            }

            $this->agenda->verificarSinCruceAgenda((int) $docente->id_docente, $inicio, $duracion, $unicos);

            return (int) DB::table(self::GRUPALES)->insertGetId([
                'id_escuela' => $escuela,
                'id_periodo' => $periodo,
                'id_seccion' => $seccionId,
                'id_docente' => $docente->id_docente,
                'tema' => $datos['tema'],
                'fecha_hora' => $turno['inicio_iso'],
                'duracion_minutos' => $duracion,
                'modalidad' => $datos['modalidad'] ?? $turno['modalidad'],
                'lugar' => $datos['lugar'] ?? $turno['lugar'],
                'participantes' => json_encode($unicos, JSON_THROW_ON_ERROR),
                'estado' => 'Programada',
            ]);
        });

        if ($unicos !== []) {
            $personas = DB::table('core.estudiante')->whereIn('id_estudiante', $unicos)->pluck('id_persona');
            foreach ($personas as $personaEst) {
                $this->avisos->avisar((int) $personaEst, 'Se programó una sesión grupal de Consejería académica: '.$datos['tema'].'.');
            }
        }

        return $id;
    }

    public function cancelarTurno(int $personaDocente, int $cuentaDocente, int $solicitudId, string $motivo): void
    {
        $personaEst = DB::transaction(function () use ($personaDocente, $cuentaDocente, $solicitudId, $motivo): ?int {
            SolicitudTutoriaService::bloquearAgenda();
            $docente = DB::table('core.docente')->where('id_persona', $personaDocente)->where('estado', 'Activo')->first(['id_docente']);
            throw_if($docente === null, ModelNotFoundException::class);

            $solicitud = DB::table(self::SOLICITUDES)->where('id_solicitud', $solicitudId)
                ->where('tipo', 'Consejeria')->lockForUpdate()->first();
            throw_if($solicitud === null, ModelNotFoundException::class);

            if (! in_array($solicitud->estado, ['Pendiente', 'Programada'], true)) {
                throw ValidationException::withMessages(['solicitud' => 'Solo se pueden cancelar solicitudes pendientes o programadas.']);
            }

            $atencion = null;
            if ($solicitud->estado === 'Programada') {
                $atencion = DB::table(self::ATENCIONES)
                    ->where('id_solicitud', $solicitud->id_solicitud)
                    ->where('id_docente_consejero', $docente->id_docente)
                    ->whereNotExists(DB::table('seguimiento_estudiante.atencion_evento as ev')
                        ->whereColumn('ev.id_atencion', 'id_atencion')->where('ev.tipo', 'cancelacion'))
                    ->orderByDesc('id_atencion')
                    ->lockForUpdate()
                    ->first();
                throw_if($atencion === null, ModelNotFoundException::class);
            } elseif ($solicitud->id_seccion === null
                || ! $this->horarios->esConsejeroDeSeccion((int) $docente->id_docente, (int) $solicitud->id_seccion, (int) $solicitud->id_periodo)) {
                throw ValidationException::withMessages(['solicitud' => 'No tienes docencia teórica vigente para cancelar esta solicitud.']);
            }

            DB::table('seguimiento_estudiante.atencion_evento')->insert([
                'id_atencion' => $atencion?->id_atencion,
                'id_solicitud' => $atencion === null ? $solicitud->id_solicitud : null,
                'id_usuario' => $cuentaDocente,
                'tipo' => 'cancelacion',
                'fecha_programada' => $atencion?->fecha_hora,
                'modalidad' => $atencion?->modalidad,
                'duracion_minutos' => $atencion?->duracion_minutos,
                'lugar' => $atencion?->lugar,
                'motivo' => $motivo,
            ]);

            DB::table(self::SOLICITUDES)->where('id_solicitud', $solicitud->id_solicitud)->update([
                'estado' => 'Cancelada',
                'version' => DB::raw('version + 1'),
            ]);

            return DB::table('core.estudiante')->where('id_estudiante', $solicitud->id_estudiante)->value('id_persona');
        });

        if ($personaEst !== null) {
            $this->avisos->avisar((int) $personaEst, 'Se canceló tu atención de Consejería académica.');
        }
    }

    public function cancelarGrupal(int $personaDocente, int $grupalId, string $motivo): void
    {
        $aviso = DB::transaction(function () use ($personaDocente, $grupalId): array {
            SolicitudTutoriaService::bloquearAgenda();
            $docente = DB::table('core.docente')->where('id_persona', $personaDocente)->where('estado', 'Activo')->first(['id_docente']);
            throw_if($docente === null, ModelNotFoundException::class);

            $grupal = DB::table(self::GRUPALES)
                ->where('id', $grupalId)
                ->where('id_docente', $docente->id_docente)
                ->lockForUpdate()
                ->first();
            throw_if($grupal === null, ModelNotFoundException::class);

            if ($grupal->estado !== 'Programada') {
                throw ValidationException::withMessages(['grupal' => 'Solo se pueden cancelar sesiones grupales programadas.']);
            }

            DB::table(self::GRUPALES)->where('id', $grupalId)->update(['estado' => 'Cancelada']);
            $participantes = json_decode((string) $grupal->participantes, true);

            return [
                'tema' => $grupal->tema,
                'ids' => is_array($participantes) ? array_values(array_filter(array_map('intval', $participantes))) : [],
            ];
        });

        if ($aviso['ids'] !== []) {
            $personas = DB::table('core.estudiante')->whereIn('id_estudiante', $aviso['ids'])->pluck('id_persona');
            foreach ($personas as $personaEst) {
                $this->avisos->avisar((int) $personaEst, 'Se canceló la sesión grupal de Consejería académica: '.$aviso['tema'].'.');
            }
        }
    }

    public function registrarResultado(User $actor, int $personaDocente, int $atencionId, array $datos): array
    {
        return DB::transaction(function () use ($actor, $personaDocente, $atencionId, $datos): array {
            SolicitudTutoriaService::bloquearAgenda();
            $docente = DB::table('core.docente')->where('id_persona', $personaDocente)->first(['id_docente']);
            throw_if($docente === null, ModelNotFoundException::class);

            $atencion = DB::table(self::ATENCIONES.' as a')
                ->join(self::SOLICITUDES.' as s', 's.id_solicitud', '=', 'a.id_solicitud')
                ->where('a.id_atencion', $atencionId)
                ->where('a.id_docente_consejero', $docente->id_docente)
                ->where('s.tipo', 'Consejeria')
                ->lock('for update of a')
                ->first(['a.*', 's.id_estudiante', 's.id_periodo', 's.estado as estado_solicitud']);
            throw_if($atencion === null, ModelNotFoundException::class);

            $claveCont = 'cont-consejeria-'.$atencionId;
            $continuacionActiva = DB::table(self::SOLICITUDES)
                ->where('id_estudiante', $atencion->id_estudiante)
                ->where('asunto', 'like', "%[{$claveCont}]%")
                ->whereIn('estado', ['Programada', 'Atendida'])
                ->exists();
            if ($continuacionActiva) {
                throw ValidationException::withMessages(['resultado' => 'Ya existe una continuación programada o atendida; resuélvela antes de rectificar.']);
            }

            $resultado = $datos['resultado'];
            $contenido = [
                'resultado' => $resultado,
                'actividad' => $datos['actividad'] ?? 'Sesión de consejería',
                'acuerdos' => $datos['acuerdos'] ?? '',
            ];
            $huella = hash('sha256', json_encode($contenido, JSON_THROW_ON_ERROR));
            $ultimaVersion = (int) DB::table(self::FICHAS)->where('id_atencion', $atencionId)->max('version');

            DB::table(self::FICHAS)->insert([
                'id_atencion' => $atencionId,
                'version' => $ultimaVersion + 1,
                'tipo' => 'Consejeria',
                'resultado' => $resultado,
                'contenido' => json_encode($contenido, JSON_THROW_ON_ERROR),
                'huella' => $huella,
                'emitido_por' => $actor->id,
            ]);

            DB::table(self::ATENCIONES)->where('id_atencion', $atencionId)->update([
                'actividad' => $contenido['actividad'],
                'acuerdos' => $contenido['acuerdos'],
                'observaciones' => $datos['observaciones'] ?? null,
                'resultado' => $resultado,
            ]);
            DB::table(self::SOLICITUDES)->where('id_solicitud', $atencion->id_solicitud)->update([
                'estado' => 'Atendida',
                'version' => DB::raw('version + 1'),
            ]);

            $siguienteId = null;
            if ($resultado === 'NUEVA_CONSEJERIA') {
                $existe = DB::table(self::SOLICITUDES)
                    ->where('id_estudiante', $atencion->id_estudiante)
                    ->where('asunto', 'like', "%[{$claveCont}]%")
                    ->value('id_solicitud');
                $siguienteId = $existe ? (int) $existe : (int) DB::table(self::SOLICITUDES)->insertGetId([
                    'id_estudiante' => $atencion->id_estudiante,
                    'id_periodo' => $atencion->id_periodo,
                    'id_seccion' => $atencion->id_seccion,
                    'tipo' => 'Consejeria',
                    'clave_envio' => (string) Str::uuid(),
                    'asunto' => "Continuación de consejería [{$claveCont}]",
                    'descripcion' => $contenido['acuerdos'] ?: 'Seguimiento acordado en consejería.',
                    'estado' => 'Pendiente',
                ], 'id_solicitud');
            } elseif ($resultado === 'REMITIR_TUTORIA') {
                $claveRem = 'rem-consejeria-'.$atencionId;
                $existeRem = DB::table(self::SOLICITUDES)
                    ->where('id_estudiante', $atencion->id_estudiante)
                    ->where('asunto', 'like', "%[{$claveRem}]%")
                    ->value('id_solicitud');
                if ($existeRem) {
                    $siguienteId = (int) $existeRem;
                } else {
                    $tutor = $this->policy->tutoriasVigentes()
                        ->where('asignacion.id_estudiante', $atencion->id_estudiante)
                        ->where('asignacion.id_periodo', $atencion->id_periodo)
                        ->select('docente.id_persona')
                        ->first();

                    $siguienteId = (int) DB::table(self::SOLICITUDES)->insertGetId([
                        'id_estudiante' => $atencion->id_estudiante,
                        'id_periodo' => $atencion->id_periodo,
                        'tipo' => 'Tutoria',
                        'clave_envio' => (string) Str::uuid(),
                        'asunto' => "Remisión desde consejería [{$claveRem}]",
                        'descripcion' => "Remitido desde atención de consejería #{$atencionId}: ".($contenido['acuerdos'] ?: 'Requiere acompañamiento tutorial.'),
                        'estado' => 'Pendiente',
                    ], 'id_solicitud');

                    if ($tutor !== null) {
                        $this->avisos->avisar((int) $tutor->id_persona, 'Recibiste una remisión desde Consejería académica.');
                    }
                }
            }

            return ['ficha_version' => $ultimaVersion + 1, 'siguiente_solicitud' => $siguienteId];
        });
    }

    private function tipoConsejeriaId(): int
    {
        $id = DB::table('seguimiento_estudiante.tipo_atencion')->where('nombre', 'Consejería académica')->value('id_tipo_atencion');
        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('seguimiento_estudiante.tipo_atencion')->insertGetId(['nombre' => 'Consejería académica'], 'id_tipo_atencion');
    }
}
