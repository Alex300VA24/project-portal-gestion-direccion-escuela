<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class MotorSedes
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function vincularSecciones(User $usuario, int $periodo, array $ids, string $sede, array $poblaciones): void
    {
        PlanificacionSedes::administrar($usuario);
        if (! isset(PlanificacionSedes::SEDES[$sede]) || ! $ids || count($ids) > 1000) {
            PlanificacionSedes::rechazar('Seleccione secciones y una sede válida.');
        }
        $this->db->transaction(function () use ($periodo, $ids, $sede, $poblaciones) {
            abort_unless($this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first(), 404);
            $secciones = $this->db->table('core.seccion')->where('id_periodo', $periodo)->whereIn('id_seccion', $ids)->get();
            if ($secciones->count() !== count(array_unique($ids))) {
                PlanificacionSedes::rechazar('Hay secciones fuera del periodo seleccionado.');
            }
            foreach ($secciones as $s) {
                $poblacion = filter_var($poblaciones[$s->id_seccion] ?? null, FILTER_VALIDATE_INT);
                if (! $poblacion || $poblacion < 1 || $poblacion > $s->capacidad) {
                    PlanificacionSedes::rechazar('Registre una población estimada positiva dentro de la capacidad de la sección '.$s->codigo.'.');
                }
                $this->db->table('gestion_horarios.seccion_sede')->updateOrInsert(['id_seccion' => $s->id_seccion], ['sede' => $sede, 'poblacion_estimada' => $poblacion]);
            }
        });
    }

    public function vincularAmbientes(User $usuario, array $ids, string $sede): void
    {
        PlanificacionSedes::administrar($usuario);
        if (! isset(PlanificacionSedes::SEDES[$sede]) || ! $ids || count($ids) > 1000) {
            PlanificacionSedes::rechazar('Seleccione ambientes y una sede válida.');
        }
        $this->db->transaction(function () use ($ids, $sede) {
            $ambientes = $this->db->table('core.ambiente')->whereIn('id_ambiente', $ids)->lockForUpdate()->get();
            if ($ambientes->count() !== count(array_unique($ids))) {
                PlanificacionSedes::rechazar('Hay ambientes inexistentes.');
            }
            foreach ($ambientes as $r) {
                $this->db->table('gestion_horarios.ambiente_sede')->updateOrInsert(['id_ambiente' => $r->id_ambiente], ['sede' => $sede]);
            }
        });
    }

    public function asignarDocente(User $usuario, int $periodo, array $secciones, int $docente, array $tipos): void
    {
        PlanificacionSedes::administrar($usuario);
        (new PlanificacionSedes($this->db))->autorizarDocente($usuario, $docente);
        if (! $secciones || count($secciones) > 1000 || ! $tipos || array_diff($tipos, ['TEORIA', 'PRACTICA', 'LABORATORIO'])) {
            PlanificacionSedes::rechazar('Seleccione secciones y tipos de actividad válidos.');
        }
        $this->db->transaction(function () use ($periodo, $secciones, $docente, $tipos) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            $ids = $this->db->table('core.seccion')->where('id_periodo', $periodo)->whereIn('id_seccion', $secciones)->pluck('id_seccion');
            if ($ids->count() !== count(array_unique($secciones))) {
                PlanificacionSedes::rechazar('Hay secciones fuera del periodo seleccionado.');
            }
            $valle = $this->db->table('gestion_horarios.seccion_sede')->whereIn('id_seccion', $ids)->where('sede', 'VALLE_JEQUETEPEQUE')->exists();
            if ($valle && ! $this->db->table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $periodo)->where('id_docente', $docente)->where('habilitado_valle', true)->exists()) {
                PlanificacionSedes::rechazar('Habilite primero al docente para Valle Jequetepeque en este periodo.');
            }
            $actividades = $this->db->table('gestion_horarios.actividad_academica')->whereIn('id_seccion', $ids)->whereIn('tipo_actividad', $tipos)->pluck('id_actividad');
            if ($actividades->isEmpty()) {
                PlanificacionSedes::rechazar('Las secciones seleccionadas no tienen actividades de esos tipos.');
            }
            if ($this->db->table('gestion_horarios.detalle_horario as dh')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'dh.id_horario')->whereIn('dh.id_actividad', $actividades)->whereIn('h.estado', ['APROBADO', 'PUBLICADO', 'ARCHIVADO'])->exists()) {
                PlanificacionSedes::rechazar('La selección incluye actividades de horarios aprobados o publicados. No se cambiarán sus asignaciones; prepare actividades de una nueva planificación.');
            }
            $porActividad = $this->db->table('gestion_horarios.asignacion_docente')->whereIn('id_actividad', $actividades)->where('estado', 'CONFIRMADA')->lockForUpdate()->get()->groupBy('id_actividad');
            $cambiar = $insertar = [];
            foreach ($actividades as $id) {
                $actuales = $porActividad->get($id, collect());
                if ($actuales->count() > 1) {
                    PlanificacionSedes::rechazar('La actividad '.$id.' tiene varios docentes confirmados. Revise esa asignación antes de reemplazarla.');
                }
                if ($actuales->count() === 1 && (int) $actuales->first()->id_docente === $docente) {
                    continue;
                }
                $cambiar[] = $id;
                $insertar[] = ['id_actividad' => $id, 'id_docente' => $docente, 'estado' => 'CONFIRMADA'];
            }
            $this->db->table('gestion_horarios.asignacion_docente')->whereIn('id_actividad', $cambiar)->where('estado', 'CONFIRMADA')->update(['estado' => 'REASIGNADA']);
            if ($insertar) {
                $this->db->table('gestion_horarios.asignacion_docente')->insert($insertar);
            }
        }, 3);
    }

    public function entrada(int $periodo): array
    {
        if ($this->db->getSchemaBuilder()->hasTable('gestion_horarios.seccion_planificada') && $this->db->table('gestion_horarios.seccion_planificada')->where('id_periodo', $periodo)->where('activa', true)->exists()) {
            return (new EntradaOfertaPlanificada($this->db))->construir($periodo);
        }
        $planificacion = new PlanificacionSedes($this->db);
        $cal = $planificacion->calendario($periodo);
        if (! $cal) {
            PlanificacionSedes::rechazar('Configure el calendario académico del periodo.');
        }
        $rows = $this->db->table('core.seccion as s')->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.plan_estudios as pe', 'pe.id_plan', '=', 'cp.id_plan')
            ->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')->leftJoin('gestion_horarios.seccion_sede as ss', 'ss.id_seccion', '=', 's.id_seccion')
            ->where('s.id_periodo', $periodo)->where('s.estado', 'ACTIVA')->whereIn('cp.id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->orderBy('s.id_seccion')
            ->get(['s.*', 'cp.id_plan', 'pe.id_escuela', 'cp.ciclo', 'c.nombre', 'c.codigo as curso_codigo', 'c.horas_teoria', 'c.horas_practica', 'c.horas_laboratorio', 'ss.sede', 'ss.poblacion_estimada']);
        if ($rows->isEmpty()) {
            PlanificacionSedes::rechazar('No hay secciones activas en este periodo.');
        }
        if ($rows->contains(fn ($s) => ! $s->sede)) {
            PlanificacionSedes::rechazar('Asigne sede y población estimada a todas las secciones activas del periodo para generar conjuntamente.');
        }
        $ofertas = $this->db->table('gestion_horarios.oferta_seccion as os')->join('gestion_horarios.oferta_curso as o', 'o.id_oferta', '=', 'os.id_oferta')
            ->whereIn('os.id_seccion', $rows->pluck('id_seccion'))->where('os.estado', 'VIGENTE')->get(['os.id_seccion', 'o.id_periodo', 'o.id_curso_plan', 'o.tipo_oferta', 'o.estado'])->groupBy('id_seccion');
        foreach ($rows as $s) {
            $oferta = $ofertas->get($s->id_seccion, collect());
            if ($oferta->count() !== 1 || (int) $oferta->first()->id_periodo !== $periodo || (int) $oferta->first()->id_curso_plan !== (int) $s->id_curso_plan
                || $oferta->first()->tipo_oferta !== 'REGULAR' || ! in_array($oferta->first()->estado, ['PLANIFICADA', 'OFERTADA'], true)) {
                PlanificacionSedes::rechazar('La sección '.$s->codigo.' de '.$s->nombre.' requiere una oferta regular vigente inequívoca. Las repeticiones necesitan un adaptador específico antes de generarse por sedes.');
            }
        }
        $rooms = $this->db->table('core.ambiente as r')->join('gestion_horarios.ambiente_sede as rs', 'rs.id_ambiente', '=', 'r.id_ambiente')->orderBy('r.id_ambiente')->get(['r.*', 'rs.sede']);
        $ambientes = $rooms->map(fn ($r) => ['id' => (string) $r->id_ambiente, 'codigo' => $r->codigo, 'nombre' => $r->nombre,
            'tipo' => strtoupper($r->tipo) === 'LABORATORIO' ? 'LAB' : strtoupper($r->tipo), 'capacidad' => (int) $r->capacidad, 'activo' => strtoupper($r->estado) === 'ACTIVO', 'sede_id' => $r->sede])->all();
        $actividades = $this->db->table('gestion_horarios.actividad_academica')->whereIn('id_seccion', $rows->pluck('id_seccion'))->orderBy('id_actividad')->get()->groupBy('id_seccion');
        $asignaciones = $this->db->table('gestion_horarios.asignacion_docente')->whereIn('id_actividad', $actividades->flatMap(fn ($grupo) => $grupo->pluck('id_actividad')))->orderBy('id_asignacion')->get()->groupBy('id_actividad');
        $secciones = $acts = $docentesIds = [];
        foreach ($rows as $s) {
            $secciones[] = ['id' => (string) $s->id_seccion, 'plan_id' => (string) $s->id_plan, 'periodo' => (string) $periodo, 'escuela_id' => (string) $s->id_escuela, 'curso_codigo' => $s->curso_codigo, 'curso_id' => (string) $s->id_curso_plan, 'nombre' => $s->nombre, 'ciclo' => (int) $s->ciclo,
                'etiqueta' => $s->codigo, 'sede_id' => $s->sede, 'estado' => $s->estado, 'capacidad' => (int) $s->capacidad, 'poblacion_estimada' => (int) $s->poblacion_estimada,
                'cohorte_acreditada' => implode(':', [$s->id_plan, $s->sede, $s->ciclo, $s->codigo]),
                'horas' => ['T' => (int) $s->horas_teoria, 'P' => (int) $s->horas_practica, 'LAB' => (int) $s->horas_laboratorio], 'estudiantes' => []];
            foreach ($actividades->get($s->id_seccion, collect()) as $a) {
                $as = $asignaciones->get($a->id_actividad, collect())->where('estado', 'CONFIRMADA');
                if ($as->count() !== 1) {
                    PlanificacionSedes::rechazar('La actividad '.$a->id_actividad.' necesita una asignación docente confirmada y única.');
                }
                $docente = (string) $as->first()->id_docente;
                $docentesIds[] = $docente;
                $tipo = ['TEORIA' => 'T', 'PRACTICA' => 'P', 'LABORATORIO' => 'LAB'][$a->tipo_actividad] ?? null;
                if (! $tipo || ! $a->minutos_sesion || $a->minutos_sesion % 60 !== 0) {
                    PlanificacionSedes::rechazar('Configure una duración en horas enteras para la actividad '.$a->id_actividad.'.');
                }
                $grupos = 1;
                if ($tipo === 'LAB') {
                    $aforo = max(array_map(fn ($r) => $r['activo'] && $r['tipo'] === 'LAB' && $r['sede_id'] === $s->sede ? $r['capacidad'] : 0, $ambientes) ?: [0]);
                    if ($aforo < 1) {
                        PlanificacionSedes::rechazar('La sede '.$s->sede.' no tiene laboratorios activos con aforo configurado.');
                    }
                    $grupos = (int) ceil($s->poblacion_estimada / $aforo);
                }
                for ($g = 0; $g < $grupos; $g++) {
                    $acts[] = ['id' => (string) $a->id_actividad.($grupos > 1 ? ':G'.($g + 1) : ''), 'actividad_fuente' => (int) $a->id_actividad,
                        'seccion_id' => (string) $s->id_seccion, 'sede_id' => $s->sede, 'docente_id' => $docente, 'tipo' => $tipo,
                        'horas' => intdiv($a->minutos_sesion, 60), 'duraciones' => [intdiv($a->minutos_sesion, 60)],
                        'poblacion_estimada' => intdiv($s->poblacion_estimada, $grupos) + ($g < $s->poblacion_estimada % $grupos ? 1 : 0),
                        'estudiantes' => [], 'subgrupo' => $tipo === 'LAB' ? 'G'.($g + 1) : null, 'repeticion' => false,
                        'fuente_asignacion' => 'POSTGRESQL_ASIGNACION_CONFIRMADA'];
                }
                if ($tipo === 'LAB') {
                    $secciones[array_key_last($secciones)]['cantidad_grupos_laboratorio'] = $grupos;
                }
            }
        }

        return $this->completarEntrada($periodo, $cal, $ambientes, $secciones, $acts, $docentesIds);
    }

    public function completarEntrada(int $periodo, array $cal, array $ambientes, array $secciones, array $acts, array $docentesIds): array
    {
        $habilitados = $this->db->table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $periodo)->where('habilitado_valle', true)->orderBy('id_docente')->pluck('id_docente')->map(fn ($id) => (string) $id)->all();
        $docentesIds = array_values(array_unique(array_merge($docentesIds, $habilitados)));
        $docentes = $this->db->table('core.docente as d')->join('core.persona as p', 'p.id_persona', '=', 'd.id_persona')->whereIn('d.id_docente', $docentesIds)->orderBy('d.id_docente')
            ->get(['d.*', 'p.nombres', 'p.apellido_paterno', 'p.apellido_materno']);
        $declaraciones = $this->db->table('gestion_horarios.declaracion_disponibilidad')->where('id_periodo', $periodo)->whereIn('id_docente', $docentesIds)->get()->keyBy('id_docente');
        $bloques = $this->db->table('gestion_horarios.bloque_horario')->where('id_periodo', $periodo)->get()->keyBy('id_bloque');
        $baseActual = $bloques->sortBy('hora_inicio')->map(fn ($b) => ['inicio' => PlanificacionSedes::horaMotor($b->hora_inicio), 'fin' => PlanificacionSedes::horaMotor($b->hora_fin)])->values()->all();
        $baseConfigurada = array_map(fn ($b) => ['inicio' => $b['inicio'], 'fin' => $b['fin']], $cal['bloques_hora_base']);
        if ($baseActual !== $baseConfigurada) {
            PlanificacionSedes::rechazar('Los bloques del periodo cambiaron. Confirme nuevamente el calendario antes de generar.');
        }
        $franjas = $this->db->table('gestion_horarios.disponibilidad_docente')->where('id_periodo', $periodo)->whereIn('id_docente', $docentesIds)->orderBy('id_disponibilidad')->get()->groupBy('id_docente');
        $disponibilidades = $config = [];
        foreach ($docentesIds as $docente) {
            $d = $declaraciones->get($docente);
            $config[] = ['docente_id' => $docente, 'habilitado_valle' => (bool) ($d?->habilitado_valle ?? false), 'dia_valle' => $d?->dia_valle, 'version' => (int) ($d?->version_configuracion ?? 0)];
            $ws = [];
            foreach ($franjas->get($docente, collect()) as $f) {
                if (! $d?->habilitado_valle || $f->dia_semana !== $d->dia_valle) {
                    $b = $bloques->get($f->id_bloque);
                    $ws[] = ['dia' => $f->dia_semana, 'inicio' => PlanificacionSedes::horaMotor($b->hora_inicio), 'fin' => PlanificacionSedes::horaMotor($b->hora_fin)];
                }
            }
            foreach ($d ? json_decode($d->franjas_valle, true, 512, JSON_THROW_ON_ERROR) : [] as $clave) {
                [$id, $dia] = explode(':', $clave);
                $b = $bloques->get($id);
                if (! $b || ! $d->habilitado_valle || $dia !== $d->dia_valle) {
                    PlanificacionSedes::rechazar('Revise los intervalos de Valle del docente '.$docente.'.');
                }
                $ws[] = ['dia' => $dia, 'inicio' => PlanificacionSedes::horaMotor($b->hora_inicio), 'fin' => PlanificacionSedes::horaMotor($b->hora_fin)];
            }
            $disponibilidades[] = ['docente_id' => $docente, 'estado' => 'DECLARADA', 'franjas' => $d?->estado === 'PRESENTADA' ? $ws : []];
        }
        $bloqueos = [];
        foreach ($this->db->table('gestion_horarios.ambiente_bloqueo')->where('id_periodo', $periodo)->orderBy('id_bloqueo')->get() as $b) {
            if (! $b->dia_semana || ! $b->hora_inicio || ! $b->hora_fin || $b->fecha_inicio || $b->fecha_fin) {
                PlanificacionSedes::rechazar('Hay un bloqueo con fechas o jornada no representable por el motor semanal. Revíselo antes de generar.');
            }
            $bloqueos[] = ['id' => (string) $b->id_bloqueo, 'alcance' => 'AMBIENTE', 'fuente' => 'POSTGRESQL', 'datos' => ['ambiente_id' => (string) $b->id_ambiente, 'dia' => $b->dia_semana, 'inicio' => PlanificacionSedes::horaMotor($b->hora_inicio), 'fin' => PlanificacionSedes::horaMotor($b->hora_fin)]];
        }
        $restricciones = $this->db->table('gestion_horarios.restriccion as r')->leftJoin('gestion_horarios.detalle_restriccion as dr', 'dr.id_restriccion', '=', 'r.id_restriccion')
            ->where('r.activa', true)->where(fn ($q) => $q->whereNull('dr.id_periodo')->orWhere('dr.id_periodo', $periodo))->orderBy('r.id_restriccion')->orderBy('dr.id_detalle_restriccion')
            ->get(['r.codigo', 'r.tipo', 'r.severidad', 'dr.ambito', 'dr.parametros']);
        foreach ($restricciones as $r) {
            $parametros = $r->parametros ? json_decode($r->parametros, true, 512, JSON_THROW_ON_ERROR) : [];
            if ($r->severidad === 'DURA' && in_array($parametros['contrato'] ?? '', ['BLOQUEO_SEMANAL_V1', 'QA_BLOQUEO_V1'], true)) {
                $p = BloqueosAcademicos::parametros($parametros['alcance'], (string) ($parametros['objetivo'] ?? ''), $parametros['dia'], $parametros['inicio'], $parametros['fin']);
                $datos = ['dia' => $p['dia'], 'inicio' => $p['inicio'], 'fin' => $p['fin']];
                if ($p['alcance'] !== 'GLOBAL') {
                    $datos[match ($p['alcance']) {
                        'DOCENTE' => 'docente_id','AMBIENTE' => 'ambiente_id','CICLO' => 'ciclo'
                    }] = $p['alcance'] === 'CICLO' ? $p['objetivo'] : (string) $p['objetivo'];
                }
                $bloqueos[] = ['id' => $r->codigo, 'alcance' => $p['alcance'], 'fuente' => 'POSTGRESQL', 'datos' => $datos];

                continue;
            }
            if ($r->severidad !== 'DURA' || ! in_array($r->tipo, ['CRUCE_DOCENTE', 'CRUCE_AMBIENTE', 'CAPACIDAD_INSUFICIENTE', 'AMBIENTE_INCOMPATIBLE', 'FUERA_DISPONIBILIDAD', 'AMBIENTE_BLOQUEADO', 'HORAS_INCOMPLETAS', 'PERIODO_INCOMPATIBLE'], true) || $parametros) {
                PlanificacionSedes::rechazar('La restricción '.$r->codigo.' requiere una traducción explícita al motor por sedes. Revísela antes de generar; no se omitirá.');
            }
        }
        $externas = $this->db->table('gestion_horarios.detalle_horario as dh')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'dh.id_horario')
            ->join('gestion_horarios.actividad_academica as a', 'a.id_actividad', '=', 'dh.id_actividad')->join('gestion_horarios.asignacion_docente as ad', 'ad.id_actividad', '=', 'a.id_actividad')
            ->where('h.id_periodo', $periodo)->whereIn('h.estado', ['APROBADO', 'PUBLICADO'])->where('ad.estado', 'CONFIRMADA')->whereIn('ad.id_docente', $docentesIds)
            ->whereNotIn('a.id_actividad', array_unique(array_column($acts, 'actividad_fuente')))->orderBy('dh.id_detalle')
            ->get(['ad.id_docente', 'a.dia_semana', 'a.hora_inicio', 'a.hora_fin']);
        $ocupaciones = $this->db->table('gestion_horarios.detalle_horario as dh')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'dh.id_horario')->join('gestion_horarios.actividad_academica as a', 'a.id_actividad', '=', 'dh.id_actividad')
            ->where('h.id_periodo', $periodo)->whereIn('h.estado', ['APROBADO', 'PUBLICADO'])->whereIn('dh.id_ambiente', array_column(array_filter($ambientes, fn ($r) => $r['activo']), 'id'))
            ->whereNotIn('a.id_actividad', array_unique(array_column($acts, 'actividad_fuente')))->orderBy('dh.id_detalle')->get(['dh.id_detalle', 'dh.id_ambiente', 'a.dia_semana', 'a.hora_inicio', 'a.hora_fin']);
        foreach ($ocupaciones as $s) {
            $bloqueos[] = ['id' => 'HORARIO:'.$s->id_detalle, 'alcance' => 'AMBIENTE', 'fuente' => 'POSTGRESQL_PUBLICADO', 'datos' => ['ambiente_id' => (string) $s->id_ambiente, 'dia' => $s->dia_semana, 'inicio' => PlanificacionSedes::horaMotor($s->hora_inicio), 'fin' => PlanificacionSedes::horaMotor($s->hora_fin)]];
        }

        $entrada = ['contrato' => 'HORARIOS_MOTOR_V1', 'periodo' => (string) $periodo, 'configuracion' => ['calendario' => $cal],
            'secciones' => $secciones, 'actividades' => $acts, 'ambientes' => $ambientes,
            'docentes' => $docentes->map(fn ($d) => ['id' => (string) $d->id_docente, 'nombre' => trim($d->nombres.' '.$d->apellido_paterno.' '.$d->apellido_materno), 'estado' => strtoupper($d->estado), 'max_horas_semanales' => $d->horas_maximas === null ? null : (int) $d->horas_maximas])->all(),
            'disponibilidades' => $disponibilidades, 'bloqueos' => $bloqueos, 'sesiones' => [], 'alcance' => [],
            'distribucion_sedes' => ['version' => 'SEDES_DOCENTES_V1', 'trujillo_id' => 'TRUJILLO', 'valle_id' => 'VALLE_JEQUETEPEQUE', 'docentes' => $config,
                'sesiones_externas' => $externas->map(fn ($s) => ['docente_id' => (string) $s->id_docente, 'dia' => $s->dia_semana, 'inicio' => PlanificacionSedes::horaMotor($s->hora_inicio), 'fin' => PlanificacionSedes::horaMotor($s->hora_fin)])->all()]];
        if ($this->db->getSchemaBuilder()->hasTable(PrioridadDocenteInstitucional::TABLA)) {
            $revision = $this->db->table(PrioridadDocenteInstitucional::TABLA)->orderByDesc('version')->first();
            if ($revision) {
                $orden = json_decode($revision->orden, true, 512, JSON_THROW_ON_ERROR);
                $entrada['prioridad_docente'] = ['politica' => 'SOFT_P01_LEXICOGRAFICA_V1', 'version' => (int) $revision->version, 'orden' => array_map(fn ($id, $i) => ['docente_id' => (string) $id, 'posicion' => $i + 1], $orden, array_keys($orden))];
            }
        }
        return $entrada;
    }

    public function invocar(array $entrada): array
    {
        $dir = app_path('Modules/GestionHorarios/Engine/python');
        $proceso = new Process([(string) config('gestion_horarios_integracion.python', 'python'), '-B', '-m', 'scripts.motor_aplicacion'], $dir,
            ['PYTHONPATH' => $dir, 'PYTHONDONTWRITEBYTECODE' => '1']);
        $json = json_encode($entrada, JSON_THROW_ON_ERROR);
        if (strlen($json) > 8_000_000) {
            PlanificacionSedes::rechazar('La instancia supera el tamaño permitido.');
        }
        $proceso->setInput($json)->setTimeout(($entrada['tiempo_limite'] ?? 30) + 60);
        try {
            $proceso->run();
        } catch (ProcessTimedOutException) {
            PlanificacionSedes::rechazar('El motor excedió el tiempo de ejecución. Se conservaron las propuestas existentes.');
        } catch (\Symfony\Component\Process\Exception\RuntimeException $e) {
            report($e);
            PlanificacionSedes::rechazar('No se pudo iniciar Python. Revise HORARIOS_PYTHON.');
        }
        if (! $proceso->isSuccessful()) {
            report(new \RuntimeException($proceso->getErrorOutput()));
            PlanificacionSedes::rechazar('No se pudo ejecutar Python/OR-Tools. Revise HORARIOS_PYTHON y las dependencias del motor.');
        }
        if (strlen($proceso->getOutput()) > 16_000_000) {
            PlanificacionSedes::rechazar('La respuesta del motor supera el tamaño permitido.');
        }
        try {
            $resultado = json_decode($proceso->getOutput(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            report($e);
            PlanificacionSedes::rechazar('El motor devolvió una respuesta inválida. No se guardaron cambios.');
        }
        if (($resultado['contrato'] ?? null) !== 'HORARIOS_RESULTADO_V1') {
            PlanificacionSedes::rechazar('El motor devolvió un contrato inesperado.');
        }

        return $resultado;
    }

    public function generar(User $usuario, int $periodo, int $segundos, bool $soloRevisar = false, ?string $base = null, array $alcance = []): array
    {
        PlanificacionSedes::administrar($usuario);
        if ($segundos < 1 || $segundos > 150) {
            PlanificacionSedes::rechazar('El tiempo de búsqueda debe estar entre 1 y 150 segundos.');
        }
        $entrada = $this->db->transaction(function () use ($periodo) {
            if ($this->db->transactionLevel() === 1) {
                $this->db->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }

            return $this->entrada($periodo);
        });
        $huella = PropuestasHorarios::huella($entrada);
        if ($base !== null) {
            $anterior = (new PropuestasHorarios($this->db))->leer($base);
            if ((int) $anterior['registro']->id_periodo !== $periodo) {
                PlanificacionSedes::rechazar('La propuesta corresponde a otro periodo.');
            }
            $entrada['sesiones'] = $anterior['resultado']['sesiones'] ?? [];
            $entrada['objetivo_generacion'] = 'reorganizar';
        }
        if ($alcance) {
            $seleccion = [];
            foreach ($alcance as $id) {
                $actividad = collect($entrada['actividades'])->first(fn ($a) => $a['id'] === $id || in_array($id, $a['actividades_fuente'] ?? [], true));
                if (! $actividad) {
                    PlanificacionSedes::rechazar('La selección contiene actividades que ya cambiaron. Actualice antes de generar.');
                }
                $seleccion[] = $actividad['id'];
            }
            $entrada['alcance'] = array_values(array_unique($seleccion));
        }
        $pre = $this->invocar($entrada + ['operacion' => 'COMPROBAR_PREPARACION']);
        if ($soloRevisar || ($pre['bloqueadas'] ?? 1) > 0) {
            return $pre;
        }
        $resultado = $this->invocar($entrada + ['operacion' => $base ? 'REORGANIZAR_HORARIO' : 'GENERAR_HORARIO', 'tiempo_limite' => $segundos]);
        if (! in_array($resultado['estado'] ?? '', ['OPTIMAL', 'FEASIBLE'], true)) {
            return $resultado;
        }
        $parcial = (bool) $alcance;
        $validacion = $this->invocar($entrada + ['operacion' => 'VALIDAR_HORARIO', 'sesiones_candidatas' => $resultado['sesiones'], 'completa' => ! $parcial]);
        if (($validacion['validacion_operativa']['valida'] ?? false) !== true || (! $parcial && ($validacion['validacion_operativa']['completa'] ?? false) !== true) || ($resultado['validacion_historica']['cumple_reglas_con_datos_disponibles'] ?? false) !== true) {
            PlanificacionSedes::rechazar('El resultado no superó la validación independiente. No se guardó la propuesta.');
        }

        return $this->db->transaction(function () use ($usuario, $periodo, $entrada, $huella, $resultado, $parcial) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            if (! hash_equals($huella, PropuestasHorarios::huella($this->entrada($periodo)))) {
                PlanificacionSedes::rechazar('La configuración cambió durante la generación. Revise y genere nuevamente.');
            }
            $id = (new PropuestasHorarios($this->db))->registrar($usuario, $entrada, $resultado, $parcial);

            return $resultado + ['propuesta_id' => $id];
        });
    }

    public function revalidar(User $usuario, int $periodo, string $id): array
    {
        $servicio = new PropuestasHorarios($this->db);
        abort_unless((int) $servicio->leer($id)['registro']->id_periodo === $periodo, 404);

        return $servicio->validar($usuario, $id) + ['propuesta_id' => $id];
    }
}
