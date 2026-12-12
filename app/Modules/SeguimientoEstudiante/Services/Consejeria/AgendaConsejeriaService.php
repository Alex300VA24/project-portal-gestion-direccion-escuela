<?php

namespace App\Modules\SeguimientoEstudiante\Services\Consejeria;

use App\Modules\SeguimientoEstudiante\Services\SolicitudTutoriaService;
use App\Shared\Services\Integraciones\HorariosParaSeguimiento;
use Carbon\CarbonImmutable;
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

    /** @return list<array{int,int}> */
    private function reservasActivasDocente(int $docente, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $citas = DB::table('seguimiento_estudiante.atencion as a')
            ->leftJoin('seguimiento_estudiante.tutor_asignacion as ta', 'ta.id_asignacion', '=', 'a.id_asignacion')
            ->join('seguimiento_estudiante.solicitud_estudiante as s', 's.id_solicitud', '=', 'a.id_solicitud')
            ->where(fn ($q) => $q->where('ta.id_docente', $docente)->orWhere('a.id_docente_consejero', $docente))
            ->whereIn('s.estado', ['Programada', 'Atendida'])
            ->whereNotNull('a.duracion_minutos')
            ->where('a.fecha_hora', '>=', $desde->toIso8601String())
            ->where('a.fecha_hora', '<', $hasta->toIso8601String())
            ->whereNotExists(DB::table('seguimiento_estudiante.atencion_evento as ev')
                ->whereColumn('ev.id_atencion', 'a.id_atencion')->where('ev.tipo', 'cancelacion'))
            ->get(['a.fecha_hora', 'a.duracion_minutos']);

        $intervalos = [];
        foreach ($citas as $c) {
            $ini = CarbonImmutable::parse($c->fecha_hora);
            $intervalos[] = [$ini->timestamp, $ini->addMinutes((int) $c->duracion_minutos)->timestamp];
        }

        $grupales = DB::table('seguimiento_estudiante.consejeria_grupal')
            ->where('id_docente', $docente)
            ->whereIn('estado', ['Programada', 'Realizada'])
            ->where('fecha_hora', '>=', $desde->toIso8601String())
            ->where('fecha_hora', '<', $hasta->toIso8601String())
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
