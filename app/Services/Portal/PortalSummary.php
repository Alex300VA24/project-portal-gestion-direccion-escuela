<?php

namespace App\Services\Portal;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Datos institucionales de solo lectura para el inicio del portal. */
final class PortalSummary
{
    /** Roles que ven las cifras generales de la Escuela. */
    private const ROLES_CON_CIFRAS = ['director_escuela', 'secretaria'];

    /**
     * Período académico en curso y su avance.
     *
     * @return array{code: string, start: Carbon, end: Carbon, week: int, weeks: int, percent: int, daysLeft: int, next: ?array}|null
     */
    public function period(): ?array
    {
        if (! $this->has('core.periodo_academico')) {
            return null;
        }

        $period = DB::table('core.periodo_academico')->where('estado', 'Activo')->orderByDesc('fecha_inicio')->first();

        if (! $period) {
            return null;
        }

        $today = Carbon::today();
        $start = Carbon::parse($period->fecha_inicio);
        $end = Carbon::parse($period->fecha_fin);
        $weeks = max(1, (int) $period->numero_semanas);
        $days = max(1, (int) $start->diffInDays($end));
        $elapsed = min($days, max(0, (int) $start->diffInDays($today, false)));
        $next = DB::table('core.periodo_academico')->where('fecha_inicio', '>', $period->fecha_fin)
            ->orderBy('fecha_inicio')->first(['codigo', 'fecha_inicio']);

        return [
            'code' => $period->codigo,
            'start' => $start,
            'end' => $end,
            'week' => $today->lt($start) ? 0 : min($weeks, intdiv($elapsed, 7) + 1),
            'weeks' => $weeks,
            'percent' => (int) round(100 * $elapsed / $days),
            'daysLeft' => max(0, (int) $today->diffInDays($end, false)),
            'next' => $next ? ['code' => $next->codigo, 'start' => Carbon::parse($next->fecha_inicio)] : null,
        ];
    }

    /**
     * Cifras de la Escuela, solo para los roles de gestión.
     *
     * @return list<array{label: string, value: int}>
     */
    public function figures(?string $role, ?array $period): array
    {
        if (! in_array($role, self::ROLES_CON_CIFRAS, true) || ! $this->has('core.estudiante')) {
            return [];
        }

        $sections = DB::table('core.seccion as s')
            ->join('core.periodo_academico as p', 'p.id_periodo', '=', 's.id_periodo')
            ->where('p.codigo', $period['code'] ?? '');

        return [
            ['label' => 'Estudiantes registrados', 'value' => DB::table('core.estudiante')->count()],
            ['label' => 'Docentes registrados', 'value' => DB::table('core.docente')->count()],
            ['label' => 'Cursos registrados', 'value' => DB::table('core.curso')->count()],
            ['label' => 'Secciones del período', 'value' => $sections->count()],
        ];
    }

    /** Roles que ven la bandeja de pendientes de sus módulos. */
    private const ROLES_CON_BANDEJA = ['director_escuela', 'secretaria', 'comite_calidad', 'director_cotecu', 'bienestar'];

    /** Registros que esperan atención: módulo, tabla, columna de estado, estados y descripción. */
    private const PENDIENTES = [
        ['PMA', 'prematricula.solicitud_prematricula', 'estado', ['ENVIADA'], 'Solicitudes de pre matrícula por revisar'],
        ['BIE', 'bienestar.solicitud_apoyo', 'estado', ['enviada', 'recibida', 'remitida'], 'Solicitudes de apoyo en trámite'],
        ['SES', 'seguimiento_estudiante.alerta_sat', 'estado', ['Abierta'], 'Alertas académicas abiertas'],
        ['SES', 'seguimiento_estudiante.solicitud_estudiante', 'estado', ['Pendiente'], 'Solicitudes de estudiantes sin atender'],
        ['COT', 'cotecu.silabos', 'estado', ['Pendiente', 'Observado'], 'Sílabos pendientes u observados'],
        ['COT', 'cotecu.planes_curriculares', 'estado', ['Pendiente', 'Observado'], 'Planes curriculares por validar'],
        ['CAL', 'calidad.evidencia_acreditacion', 'estado_validacion', ['pendiente'], 'Evidencias de acreditación por validar'],
        ['CAL', 'calidad.pendiente_validacion', 'estado', ['abierto'], 'Validaciones de calidad abiertas'],
        ['HOR', 'gestion_horarios.declaracion_disponibilidad', 'estado', ['PENDIENTE'], 'Disponibilidades docentes por presentar'],
    ];

    /**
     * Bloque principal del inicio: cursos propios para docentes y estudiantes, pendientes por atender
     * para los roles de gestión. Los demás roles no tienen bloque.
     *
     * @param  list<array<string, mixed>>  $modules  Módulos habilitados del rol.
     * @return array{title: string, empty: string, items: list<array{title: string, detail: string, value: int, unit: ?string, icon: string, url: string}>}|null
     */
    public function agenda(User $user, string $role, array $modules, ?array $period): ?array
    {
        $modules = array_column($modules, null, 'code');

        return match (true) {
            $role === 'profesor' => $this->agendaDocente($user, $modules, $period),
            $role === 'alumno' => [
                'title' => 'Mis cursos del período',
                'empty' => 'No tienes cursos matriculados en el período actual.',
                'items' => $this->enrolledCourses($user, $modules['MAT'] ?? null, $period),
            ],
            in_array($role, self::ROLES_CON_BANDEJA, true) => [
                'title' => 'Pendientes por atender',
                'empty' => 'No hay nada pendiente en tus módulos.',
                'items' => $this->pending($modules, $user, $role),
            ],
            default => null,
        };
    }

    private function agendaDocente(User $user, array $modules, ?array $period): array
    {
        $pendientes = $this->pending(array_intersect_key($modules, ['SES' => true]), $user, 'profesor');

        return [
            'title' => $pendientes ? 'Cursos y pendientes de Coordinación' : 'Mis cursos del período',
            'empty' => 'No tienes secciones a tu cargo en el período actual.',
            'items' => [...$this->taughtSections($user, $modules['HOR'] ?? null, $period), ...$pendientes],
        ];
    }

    private function pending(array $modules, User $user, string $role): array
    {
        $items = [];

        foreach (self::PENDIENTES as [$code, $table, $column, $states, $title]) {
            if (! isset($modules[$code]) || ! $this->has($table)) {
                continue;
            }

            $query = DB::table($table.' as registro')->whereIn('registro.'.$column, $states);
            if ($code === 'SES') {
                if (! in_array($role, ['director_escuela', 'profesor'], true) || ($table === 'seguimiento_estudiante.alerta_sat' && ! $user->can('seguimiento-estudiante.alerta.view'))) {
                    continue;
                }
                $persona = app(SeguimientoEstudianteService::class)->personaActual($user);
                if ($persona === null || ! $user->can('seguimiento-estudiante.view')
                    || ! $user->can('seguimiento-estudiante.directorio.coordinacion')) {
                    continue;
                }
                $query->join('core.estudiante', 'core.estudiante.id_estudiante', '=', 'registro.id_estudiante')
                    ->whereExists(app(ExpedientePolicy::class)->coordinacion($user, $persona)
                        ->whereColumn('ambito.id_periodo', 'registro.id_periodo'));
            }

            if ($count = $query->count()) {
                $items[] = [
                    'title' => $title, 'detail' => $modules[$code]['name'], 'value' => $count, 'unit' => null,
                    'icon' => $modules[$code]['icon'], 'url' => $modules[$code]['url'],
                ];
            }
        }

        return collect($items)->sortByDesc('value')->values()->all();
    }

    private function taughtSections(User $user, ?array $module, ?array $period): array
    {
        if (! $module || ! $period || ! $this->has('core.docente')) {
            return [];
        }

        return $this->sections($period)
            ->join('core.docente as d', 'd.id_docente', '=', 's.id_docente_responsable')
            ->join('seguridad.usuario as u', 'u.id_persona', '=', 'd.id_persona')
            ->leftJoin('gestion_matriculas.matricula_detalle as md', fn ($join) => $join
                ->on('md.id_seccion', '=', 's.id_seccion')->where('md.estado', 'Matriculado'))
            ->where('u.correo_institucional', $user->email)
            ->groupBy('s.id_seccion', 's.codigo', 'c.codigo', 'c.nombre')
            ->orderBy('c.nombre')->orderBy('s.codigo')
            ->selectRaw('c.codigo as curso, c.nombre, s.codigo as seccion, count(md.id_detalle) as total')
            ->get()
            ->map(fn ($row) => [
                'title' => $row->nombre, 'detail' => "{$row->curso} · Sección {$row->seccion}",
                'value' => (int) $row->total, 'unit' => 'matriculados', 'icon' => $module['icon'], 'url' => $module['url'],
            ])->all();
    }

    private function enrolledCourses(User $user, ?array $module, ?array $period): array
    {
        if (! $module || ! $period || ! $this->has('gestion_matriculas.matricula')) {
            return [];
        }

        return $this->sections($period)
            ->join('gestion_matriculas.matricula_detalle as md', 'md.id_seccion', '=', 's.id_seccion')
            ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'md.id_matricula')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'm.id_estudiante')
            ->join('seguridad.usuario as u', 'u.id_persona', '=', 'e.id_persona')
            ->where('u.correo_institucional', $user->email)
            ->where('md.estado', 'Matriculado')
            ->orderBy('c.nombre')
            ->get(['c.codigo as curso', 'c.nombre', 'c.creditos', 's.codigo as seccion'])
            ->map(fn ($row) => [
                'title' => $row->nombre, 'detail' => "{$row->curso} · Sección {$row->seccion}",
                'value' => (int) $row->creditos, 'unit' => 'créditos', 'icon' => $module['icon'], 'url' => $module['url'],
            ])->all();
    }

    /** Secciones del período en curso con su curso. */
    private function sections(array $period): Builder
    {
        return DB::table('core.seccion as s')
            ->join('core.periodo_academico as p', 'p.id_periodo', '=', 's.id_periodo')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->where('p.codigo', $period['code']);
    }

    private function has(string $table): bool
    {
        return DB::getDriverName() === 'pgsql' && Schema::hasTable($table);
    }
}
