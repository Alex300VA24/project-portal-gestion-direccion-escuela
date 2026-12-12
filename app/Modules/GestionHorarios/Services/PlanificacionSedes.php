<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use App\Modules\GestionHorarios\Contracts\ProveedorIdentidadDocente;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

final class PlanificacionSedes
{
    public const SEDES = ['TRUJILLO' => 'Trujillo', 'VALLE_JEQUETEPEQUE' => 'Valle Jequetepeque'];

    public const DIAS = ['LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES', 'SABADO'];

    public function __construct(private readonly ConnectionInterface $db) {}

    public static function administrar(User $usuario): void
    {
        abort_unless($usuario->hasAnyRole(['director_escuela', 'secretaria']), 403);
    }

    public function docentePropio(User $usuario): int
    {
        abort_unless($usuario->hasRole('profesor', 'web') && app()->bound(ProveedorIdentidadDocente::class), 403);
        $id = app(ProveedorIdentidadDocente::class)->docenteId($usuario);
        abort_unless(is_int($id) && $id > 0, 403, 'La cuenta no está vinculada a un docente.');

        return $id;
    }

    public function autorizarDocente(User $usuario, int $docente): void
    {
        if ($usuario->hasAnyRole(['director_escuela', 'secretaria'])) {
            self::administrar($usuario);
        } else {
            abort_unless($this->docentePropio($usuario) === $docente, 403);
        }
        abort_unless($this->db->table('core.docente')->where('id_docente', $docente)->whereRaw('upper(estado) = ?', ['ACTIVO'])->exists(), 404);
    }

    public function calendario(int $periodo): ?array
    {
        $json = $this->db->table('gestion_horarios.calendario_periodo')->where('id_periodo', $periodo)->value('configuracion');

        return $json ? json_decode($json, true, 512, JSON_THROW_ON_ERROR) : null;
    }

    // La declaración histórica admite lunes a sábado sin confirmar el calendario del solver.
    public function diasDisponibilidad(int $periodo): array
    {
        return $this->calendario($periodo)['dias'] ?? self::DIAS;
    }

    public function guardarCalendario(User $usuario, int $periodo, array $dias, string $recesoInicio, string $recesoFin): void
    {
        self::administrar($usuario);
        if (! $dias || array_diff($dias, self::DIAS) || count($dias) !== count(array_unique($dias))) {
            self::rechazar('Seleccione días académicos válidos.');
        }
        $bloques = $this->db->table('gestion_horarios.bloque_horario')->where('id_periodo', $periodo)->orderBy('hora_inicio')->get();
        if ($bloques->isEmpty()) {
            self::rechazar('Registre los bloques académicos del periodo antes de configurar el calendario.');
        }
        $base = [];
        foreach ($bloques as $b) {
            $inicio = self::horaMotor($b->hora_inicio);
            $fin = self::horaMotor($b->hora_fin);
            if ($fin !== $inicio + 1) {
                self::rechazar('El motor actual requiere bloques de 60 minutos; revise el calendario antes de generar.');
            }
            $base[] = ['inicio' => $inicio, 'fin' => $fin];
        }
        $a = self::horaMotor($recesoInicio);
        $b = self::horaMotor($recesoFin);
        if ($a >= $b || collect($base)->contains(fn ($x) => $x['inicio'] < $b && $a < $x['fin'])) {
            self::rechazar('El receso debe ser un intervalo positivo sin bloques académicos.');
        }
        $config = ['dias' => array_values($dias), 'hora_inicial' => min(array_column($base, 'inicio')), 'hora_final' => max(array_column($base, 'fin')),
            'receso' => ['inicio' => $a, 'fin' => $b], 'bloques_hora_base' => $base,
            'sabados_por_ciclo' => array_fill_keys(array_map('strval', range(1, 10)), in_array('SABADO', $dias, true))];
        $this->db->transaction(function () use ($periodo, $config) {
            $this->bloquearPeriodo($periodo);
            $seleccionados = $this->db->table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $periodo)->whereNotNull('dia_valle')->pluck('dia_valle')->all();
            if (array_diff($seleccionados, $config['dias'])) {
                self::rechazar('Hay docentes con un día de Valle que quedaría deshabilitado. Modifique primero sus días.');
            }
            $actual = $this->db->table('gestion_horarios.calendario_periodo')->where('id_periodo', $periodo)->first();
            $this->db->table('gestion_horarios.calendario_periodo')->updateOrInsert(['id_periodo' => $periodo], ['configuracion' => json_encode($config, JSON_THROW_ON_ERROR), 'version' => ($actual?->version ?? 0) + 1]);
        });
    }

    public static function horaMotor(string $hora): int
    {
        if (! preg_match('/^(\d{2}):00(?::00)?$/D', $hora, $m) || (int) $m[1] > 23) {
            self::rechazar('El motor requiere horas enteras y bloques configurados, sin redondear intervalos.');
        }

        return (int) $m[1];
    }

    private function bloquearPeriodo(int $periodo): void
    {
        abort_unless($this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first(), 404);
    }

    public function leer(User $usuario, int $periodo, int $docente): array
    {
        $this->autorizarDocente($usuario, $docente);
        $d = $this->db->table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $periodo)->where('id_docente', $docente)->first();
        $franjas = $this->db->table('gestion_horarios.disponibilidad_docente')->where('id_periodo', $periodo)->where('id_docente', $docente)->get(['id_bloque', 'dia_semana']);

        return ['habilitado' => (bool) ($d?->habilitado_valle ?? false), 'dia' => $d?->dia_valle ?? '',
            'version' => (int) ($d?->version_configuracion ?? 0),
            'trujillo' => $franjas->map(fn ($r) => $r->id_bloque.':'.$r->dia_semana)->all(),
            'valle' => $d ? json_decode($d->franjas_valle, true, 512, JSON_THROW_ON_ERROR) : []];
    }

    public function habilitar(User $usuario, int $periodo, array $docentes, bool $habilitar, array $versiones): void
    {
        self::administrar($usuario);
        if (! $docentes || count($docentes) > 1000 || count($docentes) !== count(array_unique($docentes))) {
            self::rechazar('Seleccione docentes válidos.');
        }
        $this->db->transaction(function () use ($periodo, $docentes, $habilitar, $versiones) {
            $this->bloquearPeriodo($periodo);
            $activos = $this->db->table('core.docente')->whereIn('id_docente', $docentes)->whereRaw('upper(estado) = ?', ['ACTIVO'])->pluck('id_docente');
            if ($activos->count() !== count($docentes)) {
                self::rechazar('La selección contiene docentes inexistentes o inactivos.');
            }
            $actuales = $this->db->table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $periodo)->whereIn('id_docente', $docentes)->lockForUpdate()->get()->keyBy('id_docente');
            $filas = [];
            foreach ($docentes as $docente) {
                $actual = $actuales->get($docente);
                $version = (int) ($actual?->version_configuracion ?? 0);
                if (! isset($versiones[$docente]) || $version !== (int) $versiones[$docente]) {
                    self::rechazar('La configuración cambió. Actualice la lista antes de aplicar la operación.');
                }
                $filas[] = ['id_periodo' => $periodo, 'id_docente' => (int) $docente, 'habilitado_valle' => $habilitar,
                    'dia_valle' => $habilitar ? $actual?->dia_valle : null, 'franjas_valle' => $habilitar ? ($actual?->franjas_valle ?? '[]') : '[]', 'version_configuracion' => $version + 1];
            }
            $this->db->table('gestion_horarios.declaracion_disponibilidad')->upsert($filas, ['id_periodo', 'id_docente'], ['habilitado_valle', 'dia_valle', 'franjas_valle', 'version_configuracion']);
        }, 3);
    }

    public function guardar(User $usuario, int $periodo, int $docente, int $version, string $dia, array $trujillo, array $valle): void
    {
        $this->autorizarDocente($usuario, $docente);
        $this->db->transaction(function () use ($usuario, $periodo, $docente, $version, $dia, $trujillo, $valle) {
            $this->bloquearPeriodo($periodo);
            if (! (new ConsultaDisponibilidadPropia($this->db))->tieneAsignaciones($periodo, $docente)) {
                self::rechazar('Sin cursos asignados para este periodo.');
            }
            $actual = $this->leer($usuario, $periodo, $docente);
            if ($actual['version'] !== $version) {
                self::rechazar('La disponibilidad cambió. Recargue antes de guardar.');
            }
            $dias = $this->diasDisponibilidad($periodo);
            if ($dia !== '' && (! $actual['habilitado'] || ! in_array($dia, $dias, true))) {
                self::rechazar('El día de Valle no está habilitado para este docente y periodo.');
            }
            if ($valle && (! $actual['habilitado'] || $dia === '')) {
                self::rechazar('Seleccione primero el día de Valle Jequetepeque.');
            }
            $bloques = $this->db->table('gestion_horarios.bloque_horario')->where('id_periodo', $periodo)->pluck('id_bloque')->all();
            if (! $bloques) {
                self::rechazar('El periodo no tiene bloques horarios registrados.');
            }
            $trujillo = self::normalizarFranjas($trujillo, $bloques, self::DIAS);
            // Conservar registros históricos fuera del calendario confirmado y la plantilla del día reservado.
            $editable = fn (string $clave) => in_array(explode(':', $clave, 2)[1], $dias, true);
            if (array_filter(array_diff($trujillo, $actual['trujillo']), fn ($clave) => ! $editable($clave))) {
                self::rechazar('Hay bloques fuera de los días académicos del periodo.');
            }
            $trujillo = array_values(array_unique(array_merge(
                array_filter($trujillo, $editable),
                array_filter($actual['trujillo'], fn ($clave) => ! $editable($clave) || ($dia !== '' && str_ends_with($clave, ':'.$dia)))
            )));
            $trujillo = self::normalizarFranjas($trujillo, $bloques, self::DIAS);
            $valle = self::normalizarFranjas($valle, $bloques, $dia === '' ? [] : [$dia]);
            $tabla = $this->db->table('gestion_horarios.declaracion_disponibilidad');
            $tabla->updateOrInsert(['id_periodo' => $periodo, 'id_docente' => $docente], ['dia_valle' => $dia ?: null, 'franjas_valle' => json_encode($valle, JSON_THROW_ON_ERROR),
                'estado' => 'PRESENTADA', 'tratamiento_regular' => 'ESTRICTA', 'presentado_en' => now(), 'version_configuracion' => $version + 1]);
            $id = $this->db->table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $periodo)->where('id_docente', $docente)->value('id_declaracion');
            // Vincular los registros históricos sin declaración, sin recrear sus filas.
            $this->db->table('gestion_horarios.disponibilidad_docente')->where('id_periodo', $periodo)->where('id_docente', $docente)
                ->whereNull('id_declaracion')->update(['id_declaracion' => $id]);
            foreach (array_diff($actual['trujillo'], $trujillo) as $clave) {
                [$bloque, $d] = explode(':', $clave, 2);
                $this->db->table('gestion_horarios.disponibilidad_docente')->where('id_periodo', $periodo)->where('id_docente', $docente)
                    ->where('id_bloque', (int) $bloque)->where('dia_semana', $d)->delete();
            }
            $filas = [];
            foreach (array_diff($trujillo, $actual['trujillo']) as $clave) {
                [$bloque, $d] = explode(':', $clave);
                $filas[] = ['id_periodo' => $periodo, 'id_docente' => $docente, 'id_declaracion' => $id, 'id_bloque' => (int) $bloque, 'dia_semana' => $d];
            }
            if ($filas) {
                $this->db->table('gestion_horarios.disponibilidad_docente')->insert($filas);
            }
        }, 3);
    }

    public static function normalizarFranjas(array $seleccion, array $bloques, array $dias): array
    {
        $permitidas = [];
        foreach ($bloques as $bloque) {
            foreach ($dias as $dia) {
                $permitidas[$bloque.':'.$dia] = true;
            }
        }
        foreach ($seleccion as $clave) {
            if (! is_string($clave) || ! isset($permitidas[$clave])) {
                self::rechazar('Hay bloques fuera del periodo, día o sede seleccionados.');
            }
        }
        $seleccion = array_values(array_unique($seleccion));
        sort($seleccion);

        return $seleccion;
    }

    public static function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['configuracion' => $mensaje]);
    }
}
