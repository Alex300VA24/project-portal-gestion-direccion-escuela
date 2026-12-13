<?php

namespace App\Modules\SeguimientoEstudiante\Services\Consejeria;

use App\Modules\SeguimientoEstudiante\Services\SolicitudTutoriaService;
use App\Shared\Services\Integraciones\HorariosParaSeguimiento;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AgendaConsejeriaService
{
    public const DISPONIBILIDAD = 'seguimiento_estudiante.consejeria_disponibilidad';

    private const DIAS_SEMANA = [
        1 => 'LUNES', 2 => 'MARTES', 3 => 'MIERCOLES',
        4 => 'JUEVES', 5 => 'VIERNES', 6 => 'SABADO',
    ];

    public function __construct(private readonly HorariosParaSeguimiento $horarios) {}

    public function registrarBloque(int $persona, int $docente, int $periodo, array $datos): int
    {
        return DB::transaction(function () use ($persona, $docente, $periodo, $datos): int {
            SolicitudTutoriaService::bloquearAgenda();
            if ($this->periodoVigente($periodo) === null) {
                throw ValidationException::withMessages(['id_periodo' => 'El período académico no está activo o ya finalizó.']);
            }
            $teoricas = $this->horarios->seccionesTeoriaConfirmadas($persona);
            if ($teoricas === null) {
                throw ValidationException::withMessages(['dia_semana' => 'La fuente horaria no está disponible en este momento.']);
            }
            if (! $teoricas->contains('id_periodo', $periodo)) {
                throw ValidationException::withMessages(['dia_semana' => 'Requiere docencia teórica confirmada en el período.']);
            }

            $clases = $this->horarios->bloquesClaseDocente($docente, $periodo);
            if ($clases === null) {
                throw ValidationException::withMessages(['dia_semana' => 'No se pudo verificar los bloques de clases para evitar cruces.']);
            }

            $inicio = substr((string) $datos['hora_inicio'], 0, 5);
            $fin = substr((string) $datos['hora_fin'], 0, 5);
            if ($inicio >= $fin) {
                throw ValidationException::withMessages(['hora_fin' => 'La hora de fin debe ser posterior al inicio.']);
            }

            foreach ($clases->where('dia_semana', $datos['dia_semana']) as $clase) {
                $cIni = substr((string) $clase->hora_inicio, 0, 5);
                $cFin = substr((string) $clase->hora_fin, 0, 5);
                if ($cIni < $fin && $cFin > $inicio) {
                    throw ValidationException::withMessages(['hora_inicio' => 'El bloque se cruza con una clase programada del docente.']);
                }
            }

            $existentes = DB::table(self::DISPONIBILIDAD)
                ->where(['id_docente' => $docente, 'id_periodo' => $periodo, 'dia_semana' => $datos['dia_semana'], 'activa' => true])
                ->lockForUpdate()
                ->get(['hora_inicio', 'hora_fin']);

            foreach ($existentes as $otro) {
                $oIni = substr((string) $otro->hora_inicio, 0, 5);
                $oFin = substr((string) $otro->hora_fin, 0, 5);
                if ($oIni < $fin && $oFin > $inicio) {
                    throw ValidationException::withMessages(['hora_inicio' => 'Ya existe una franja de consejería que se solapa en ese horario.']);
                }
            }

            return (int) DB::table(self::DISPONIBILIDAD)->insertGetId([
                'id_docente' => $docente,
                'id_periodo' => $periodo,
                'dia_semana' => $datos['dia_semana'],
                'hora_inicio' => $inicio,
                'hora_fin' => $fin,
                'duracion_minutos' => (int) ($datos['duracion_minutos'] ?? 30),
                'modalidad' => $datos['modalidad'] ?? 'Presencial',
                'lugar' => $datos['lugar'] ?? 'Sala de Consejería',
                'activa' => true,
            ]);
        });
    }

    public function desactivarBloque(int $docente, int $bloqueId): void
    {
        DB::transaction(function () use ($docente, $bloqueId): void {
            SolicitudTutoriaService::bloquearAgenda();
            DB::table(self::DISPONIBILIDAD)
                ->where('id', $bloqueId)
                ->where('id_docente', $docente)
                ->update(['activa' => false, 'actualizado_en' => now()]);
        });
    }

    /** @return array{disponible:bool,motivo:?string,turnos:list<array{fecha_hora:string,inicio_iso:string,duracion:int,modalidad:string,lugar:?string}>} */
    public function turnosDisponibles(int $docente, int $periodo, string $desdeFecha, int $dias = 7): array
    {
        $periodoRow = $this->periodoVigente($periodo);
        if ($periodoRow === null) {
            return [
                'disponible' => false,
                'motivo' => 'El período académico no está vigente para ofrecer turnos.',
                'turnos' => [],
            ];
        }

        $tieneTeoria = $this->horarios->tieneTeoriaConfirmadaEnPeriodo($docente, $periodo);
        if ($tieneTeoria === null) {
            return [
                'disponible' => false,
                'motivo' => 'No es posible ofrecer turnos porque la agenda horaria no está disponible.',
                'turnos' => [],
            ];
        }
        if (! $tieneTeoria) {
            return [
                'disponible' => false,
                'motivo' => 'El docente no cuenta con carga de teoría confirmada vigente en este período.',
                'turnos' => [],
            ];
        }

        $clases = $this->horarios->bloquesClaseDocente($docente, $periodo);
        if ($clases === null) {
            return [
                'disponible' => false,
                'motivo' => 'No es posible ofrecer turnos porque la agenda horaria no está disponible.',
                'turnos' => [],
            ];
        }

        $ventanas = DB::table(self::DISPONIBILIDAD)
            ->where(['id_docente' => $docente, 'id_periodo' => $periodo, 'activa' => true])
            ->orderBy('dia_semana')->orderBy('hora_inicio')
            ->get();

        if ($ventanas->isEmpty()) {
            return ['disponible' => true, 'motivo' => null, 'turnos' => []];
        }

        $inicioRango = CarbonImmutable::parse($desdeFecha, 'America/Lima')->startOfDay();
        $finRango = $inicioRango->addDays($dias);

        $reservas = $this->reservasActivasDocente($docente, $inicioRango, $finRango);
        $ahora = CarbonImmutable::now('America/Lima');
        $turnos = [];

        for ($d = 0; $d < $dias; $d++) {
            $fecha = $inicioRango->addDays($d);
            $fechaStr = $fecha->toDateString();
            if ($fechaStr < $periodoRow->fecha_inicio || $fechaStr > $periodoRow->fecha_fin) {
                continue;
            }
            $diaNombre = self::DIAS_SEMANA[$fecha->dayOfWeekIso] ?? null;
            if ($diaNombre === null) {
                continue;
            }

            $clasesDia = $clases->where('dia_semana', $diaNombre)->map(function ($c) use ($fecha) {
                $ini = CarbonImmutable::parse($fecha->toDateString().' '.substr((string) $c->hora_inicio, 0, 5), 'America/Lima');
                $fin = CarbonImmutable::parse($fecha->toDateString().' '.substr((string) $c->hora_fin, 0, 5), 'America/Lima');

                return [$ini->timestamp, $fin->timestamp];
            })->values()->all();

            foreach ($ventanas->where('dia_semana', $diaNombre) as $ventana) {
                $duracion = (int) $ventana->duracion_minutos;
                $cursor = CarbonImmutable::parse($fecha->toDateString().' '.substr((string) $ventana->hora_inicio, 0, 5), 'America/Lima');
                $limite = CarbonImmutable::parse($fecha->toDateString().' '.substr((string) $ventana->hora_fin, 0, 5), 'America/Lima');

                while ($cursor->addMinutes($duracion)->lte($limite)) {
                    $slotIni = $cursor->timestamp;
                    $slotFin = $cursor->addMinutes($duracion)->timestamp;

                    if ($cursor->gt($ahora)
                        && ! $this->solapa($slotIni, $slotFin, $clasesDia)
                        && ! $this->solapa($slotIni, $slotFin, $reservas)) {
                        $turnos[] = [
                            'fecha_hora' => $cursor->format('Y-m-d\TH:i'),
                            'inicio_iso' => $cursor->toIso8601String(),
                            'duracion' => $duracion,
                            'modalidad' => $ventana->modalidad,
                            'lugar' => $ventana->lugar,
                        ];
                    }

                    $cursor = $cursor->addMinutes($duracion);
                }
            }
        }

        return ['disponible' => true, 'motivo' => null, 'turnos' => $turnos];
    }

    public function validarIntervaloPeriodoYHorarios(
        int $docente,
        int $periodo,
        CarbonInterface $inicio,
        int $duracionMinutos,
        bool $requerirTeoria = false,
        ?int $personaDocente = null,
    ): void {
        $inicioLima = CarbonImmutable::instance($inicio)->setTimezone('America/Lima');
        $finLima = $inicioLima->addMinutes($duracionMinutos);

        $periodoRow = $this->periodoVigente($periodo);
        if ($periodoRow === null
            || $inicioLima->toDateString() < $periodoRow->fecha_inicio
            || $finLima->subSecond()->toDateString() > $periodoRow->fecha_fin) {
            throw ValidationException::withMessages([
                'fecha_hora' => 'La fecha seleccionada está fuera del período académico activo o el período ya venció.',
            ]);
        }

        if ($requerirTeoria) {
            $tieneTeoria = $personaDocente !== null
                ? ($this->horarios->seccionesTeoriaConfirmadas($personaDocente)?->contains('id_periodo', $periodo))
                : $this->horarios->tieneTeoriaConfirmadaEnPeriodo($docente, $periodo);
            if ($tieneTeoria === null) {
                throw ValidationException::withMessages(['fecha_hora' => 'No es posible acreditar disponibilidad porque Horarios no está disponible.']);
            }
            if (! $tieneTeoria) {
                throw ValidationException::withMessages(['fecha_hora' => 'Requiere docencia teórica confirmada vigente en el período.']);
            }
        }

        $clases = $this->horarios->bloquesClaseDocente($docente, $periodo);
        if ($clases === null) {
            throw ValidationException::withMessages([
                'fecha_hora' => 'No es posible acreditar disponibilidad porque la agenda de Horarios no está disponible.',
            ]);
        }

        $diasTocados = array_unique([
            $inicioLima->toDateString(),
            $finLima->subSecond()->toDateString(),
        ]);

        foreach ($diasTocados as $fechaDia) {
            $diaNombre = self::DIAS_SEMANA[CarbonImmutable::parse($fechaDia, 'America/Lima')->dayOfWeekIso] ?? null;
            if ($diaNombre === null) {
                continue;
            }

            foreach ($clases->where('dia_semana', $diaNombre) as $clase) {
                $cIni = CarbonImmutable::parse($fechaDia.' '.substr((string) $clase->hora_inicio, 0, 5), 'America/Lima');
                $cFin = CarbonImmutable::parse($fechaDia.' '.substr((string) $clase->hora_fin, 0, 5), 'America/Lima');
                if ($cIni->lt($finLima) && $cFin->gt($inicioLima)) {
                    throw ValidationException::withMessages([
                        'fecha_hora' => 'El horario seleccionado se cruza con una clase programada del docente.',
                    ]);
                }
            }
        }
    }

    public function cubreBloqueDisponibilidad(int $docente, int $periodo, CarbonInterface $inicio, int $duracionMinutos): bool
    {
        $inicioLima = CarbonImmutable::instance($inicio)->setTimezone('America/Lima');
        $finLima = $inicioLima->addMinutes($duracionMinutos);
        if ($inicioLima->toDateString() !== $finLima->subSecond()->toDateString()) {
            return false;
        }

        $diaNombre = self::DIAS_SEMANA[$inicioLima->dayOfWeekIso] ?? null;
        if ($diaNombre === null) {
            return false;
        }

        $horaIni = $inicioLima->format('H:i');
        $horaFin = $finLima->format('H:i') === '00:00' ? '24:00' : $finLima->format('H:i');

        return DB::table(self::DISPONIBILIDAD)
            ->where(['id_docente' => $docente, 'id_periodo' => $periodo, 'dia_semana' => $diaNombre, 'activa' => true])
            ->get(['hora_inicio', 'hora_fin'])
            ->contains(function (object $b) use ($horaIni, $horaFin): bool {
                $bIni = substr((string) $b->hora_inicio, 0, 5);
                $bFin = substr((string) $b->hora_fin, 0, 5);

                return $bIni <= $horaIni && $bFin >= $horaFin;
            });
    }

    /** @param list<int> $estudiantesIds */
    public function verificarSinCruceAgenda(
        int $docente,
        CarbonInterface $inicio,
        int $duracionMinutos,
        array $estudiantesIds = [],
        ?int $excluirAtencionId = null,
        ?int $excluirGrupalId = null,
    ): void {
        if ($this->docenteTieneCruce($docente, $inicio, $duracionMinutos, $excluirAtencionId, $excluirGrupalId)) {
            throw ValidationException::withMessages([
                'fecha_hora' => 'La fecha coincide con otra cita de tutoría o consejería del docente.',
            ]);
        }

        foreach (array_values(array_unique(array_filter(array_map('intval', $estudiantesIds)))) as $estudianteId) {
            if ($this->estudianteTieneCruce($estudianteId, $inicio, $duracionMinutos, $excluirAtencionId, $excluirGrupalId)) {
                throw ValidationException::withMessages([
                    'fecha_hora' => 'La fecha coincide con otra cita de tutoría o consejería del estudiante.',
                ]);
            }
        }
    }

    public function docenteTieneCruce(
        int $docente,
        CarbonInterface $inicio,
        int $duracionMinutos,
        ?int $excluirAtencionId = null,
        ?int $excluirGrupalId = null,
    ): bool {
        [$iniIso, $finIso] = $this->limitesIso($inicio, $duracionMinutos);

        $citasSolapadas = $this->queryAtencionesVigentes($iniIso, $finIso, $excluirAtencionId)
            ->where(fn (Builder $q) => $q->where('ta.id_docente', $docente)->orWhere('a.id_docente_consejero', $docente))
            ->exists();

        if ($citasSolapadas) {
            return true;
        }

        return DB::table('seguimiento_estudiante.consejeria_grupal')
            ->where('id_docente', $docente)
            ->whereIn('estado', ['Programada', 'Realizada'])
            ->when($excluirGrupalId !== null, fn (Builder $q) => $q->where('id', '<>', $excluirGrupalId))
            ->where('fecha_hora', '<', $finIso)
            ->whereRaw("fecha_hora + COALESCE(duracion_minutos, 30) * INTERVAL '1 minute' > ?", [$iniIso])
            ->exists();
    }

    public function estudianteTieneCruce(
        int $estudianteId,
        CarbonInterface $inicio,
        int $duracionMinutos,
        ?int $excluirAtencionId = null,
        ?int $excluirGrupalId = null,
    ): bool {
        [$iniIso, $finIso] = $this->limitesIso($inicio, $duracionMinutos);

        $citaSolapada = $this->queryAtencionesVigentes($iniIso, $finIso, $excluirAtencionId)
            ->where(fn (Builder $q) => $q->where('ta.id_estudiante', $estudianteId)->orWhere('s.id_estudiante', $estudianteId))
            ->exists();

        if ($citaSolapada) {
            return true;
        }

        $grupales = DB::table('seguimiento_estudiante.consejeria_grupal')
            ->whereIn('estado', ['Programada', 'Realizada'])
            ->when($excluirGrupalId !== null, fn (Builder $q) => $q->where('id', '<>', $excluirGrupalId))
            ->where('fecha_hora', '<', $finIso)
            ->whereRaw("fecha_hora + COALESCE(duracion_minutos, 30) * INTERVAL '1 minute' > ?", [$iniIso])
            ->pluck('participantes');

        foreach ($grupales as $json) {
            $lista = json_decode((string) $json, true);
            if (is_array($lista) && in_array($estudianteId, array_map('intval', $lista), true)) {
                return true;
            }
        }

        return false;
    }

    private function periodoVigente(int $periodo): ?object
    {
        $hoy = CarbonImmutable::now('America/Lima')->toDateString();

        return DB::table('core.periodo_academico')
            ->where('id_periodo', $periodo)
            ->where('estado', 'Activo')
            ->where('fecha_fin', '>=', $hoy)
            ->first(['id_periodo', 'fecha_inicio', 'fecha_fin']);
    }

    /** @return array{0:string,1:string} */
    private function limitesIso(CarbonInterface $inicio, int $duracionMinutos): array
    {
        $ini = CarbonImmutable::instance($inicio)->setTimezone('America/Lima');

        return [$ini->toIso8601String(), $ini->addMinutes($duracionMinutos)->toIso8601String()];
    }

    private function queryAtencionesVigentes(string $iniIso, string $finIso, ?int $excluirAtencionId = null): Builder
    {
        return DB::table('seguimiento_estudiante.atencion as a')
            ->leftJoin('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
            ->leftJoin('seguimiento_estudiante.solicitud_estudiante as s', 's.id_solicitud', '=', 'a.id_solicitud')
            ->where(function (Builder $vigentes): void {
                $vigentes->whereNull('s.id_solicitud')
                    ->orWhereNotIn('s.estado', ['Cancelada', 'Rechazada']);
            })
            ->whereNotExists(DB::table('seguimiento_estudiante.atencion_evento as ev')
                ->whereColumn('ev.id_atencion', 'a.id_atencion')->where('ev.tipo', 'cancelacion'))
            ->when($excluirAtencionId !== null, fn (Builder $q) => $q->where('a.id_atencion', '<>', $excluirAtencionId))
            ->where('a.fecha_hora', '<', $finIso)
            ->whereRaw("a.fecha_hora + COALESCE(a.duracion_minutos, 30) * INTERVAL '1 minute' > ?", [$iniIso]);
    }

    /** @return list<array{int,int}> */
    private function reservasActivasDocente(int $docente, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $citas = $this->queryAtencionesVigentes($desde->toIso8601String(), $hasta->toIso8601String())
            ->where(fn ($q) => $q->where('ta.id_docente', $docente)->orWhere('a.id_docente_consejero', $docente))
            ->whereNotNull('a.duracion_minutos')
            ->get(['a.fecha_hora', 'a.duracion_minutos']);

        $intervalos = [];
        foreach ($citas as $c) {
            $ini = CarbonImmutable::parse($c->fecha_hora);
            $intervalos[] = [$ini->timestamp, $ini->addMinutes((int) $c->duracion_minutos)->timestamp];
        }

        $grupales = DB::table('seguimiento_estudiante.consejeria_grupal')
            ->where('id_docente', $docente)
            ->whereIn('estado', ['Programada', 'Realizada'])
            ->where('fecha_hora', '<', $hasta->toIso8601String())
            ->whereRaw("fecha_hora + COALESCE(duracion_minutos, 30) * INTERVAL '1 minute' > ?", [$desde->toIso8601String()])
            ->get(['fecha_hora', 'duracion_minutos']);

        foreach ($grupales as $g) {
            $ini = CarbonImmutable::parse($g->fecha_hora);
            $intervalos[] = [$ini->timestamp, $ini->addMinutes((int) $g->duracion_minutos)->timestamp];
        }

        return $intervalos;
    }

    /** @param list<array{int,int}> $rangos */
    private function solapa(int $ini, int $fin, array $rangos): bool
    {
        foreach ($rangos as [$rIni, $rFin]) {
            if ($rIni < $fin && $rFin > $ini) {
                return true;
            }
        }

        return false;
    }
}
