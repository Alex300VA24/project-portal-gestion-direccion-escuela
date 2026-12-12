<?php

namespace App\Modules\GestionHorarios\Services;

use Illuminate\Database\ConnectionInterface;

final class EntradaOfertaPlanificada
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function construir(int $periodo): array
    {
        $cal = (new PlanificacionSedes($this->db))->calendario($periodo);
        if (! $cal) {
            PlanificacionSedes::rechazar('Configure el calendario del periodo antes de elaborar el horario.');
        }
        $rows = $this->db->table('gestion_horarios.seccion_planificada as s')->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')->join('core.plan_estudios as pe', 'pe.id_plan', '=', 'cp.id_plan')
            ->where('s.id_periodo', $periodo)->where('s.activa', true)->whereIn('cp.id_plan', ContextoAcademicoHorarios::planes()->select('id_plan'))->orderBy('s.id')->get(['s.*', 'cp.id_plan', 'pe.id_escuela', 'cp.ciclo', 'c.nombre', 'c.codigo as curso_codigo', 'c.horas_teoria', 'c.horas_practica', 'c.horas_laboratorio']);
        $acts = $this->db->table('gestion_horarios.actividad_planificada')->whereIn('seccion', $rows->pluck('id'))->orderBy('id')->get();
        $secs = [];
        $actividades = [];
        foreach ($rows as $s) {
            foreach (['horas_teoria', 'horas_practica', 'horas_laboratorio'] as $campo) {
                if ((float) $s->$campo !== (float) (int) $s->$campo) {
                    PlanificacionSedes::rechazar('Las horas de '.$s->nombre.' no corresponden a los bloques enteros configurados. Revise el currículo y el calendario.');
                }
            }
            $sec = ['id' => $s->id, 'periodo' => (string) $periodo, 'escuela_id' => (string) $s->id_escuela,
                'plan_id' => (string) $s->id_plan, 'curso_plan_id' => (string) $s->id_curso_plan, 'curso_id' => (string) $s->id_curso_plan,
                'curso_codigo' => $s->curso_codigo, 'nombre' => $s->nombre, 'ciclo' => (int) $s->ciclo, 'sede_id' => $s->sede, 'etiqueta' => $s->codigo, 'capacidad' => (int) $s->capacidad,
                'estado' => 'ACTIVA', 'estudiantes' => [], 'poblacion_estimada' => (int) $s->poblacion, 'repeticion' => $s->tipo === 'REPETICION', 'ciclo_asistente' => $s->ciclo_asistente === null ? null : (int) $s->ciclo_asistente,
                'cohorte_acreditada' => implode(':', [$s->id_plan, $s->sede, $s->ciclo, $s->codigo]),
                'horas' => ['T' => (int) $s->horas_teoria, 'P' => (int) $s->horas_practica, 'LAB' => (int) $s->horas_laboratorio]];
            $labs = $acts->where('seccion', $s->id)->where('tipo', 'LAB');
            if ($labs->count()) {
                $sec['cantidad_grupos_laboratorio'] = $labs->count();
                $sec['capacidad_laboratorio'] = $s->capacidad_lab ?: max($labs->pluck('poblacion')->all());
            }
            $secs[] = $sec;
            foreach ($acts->where('seccion', $s->id) as $a) {
                $actividades[] = ['id' => $a->id, 'seccion_id' => $s->id, 'docente_id' => $a->docente === null ? null : (string) $a->docente, 'sede_id' => $s->sede,
                    'tipo' => $a->tipo, 'horas' => (int) $a->horas, 'duraciones' => json_decode($a->duraciones, true, 512, JSON_THROW_ON_ERROR),
                    'poblacion_estimada' => (int) $a->poblacion, 'estudiantes' => [], 'subgrupo' => $a->tipo === 'LAB' ? $a->grupo : null,
                    'repeticion' => $s->tipo === 'REPETICION', 'ciclo_asistente' => $s->ciclo_asistente === null ? null : (int) $s->ciclo_asistente,
                    'fuente_asignacion' => 'ASIGNACION_PORTAL', 'compartida_id' => $a->compartida, 'participantes' => json_decode($a->participantes, true)];
            }
        }
        // Una actividad física compartida ocupa una sola vez al docente y al ambiente.
        $compartidas = [];
        foreach ($acts->whereNotNull('compartida')->groupBy('compartida') as $grupo => $miembros) {
            $ids = $miembros->pluck('id')->all();
            $fisicas = array_values(array_filter($actividades, fn ($a) => in_array($a['id'], $ids, true)));
            $base = $fisicas[0];
            $base['sesion_fisica_id'] = $grupo;
            $base['actividades_fuente'] = $ids;
            $base['secciones_participantes'] = array_column($fisicas, 'seccion_id');
            $base['poblacion_por_seccion'] = array_column($fisicas, 'poblacion_estimada', 'seccion_id');
            $base['poblacion_estimada'] = array_sum($base['poblacion_por_seccion']);
            $base['poblacion_compartida'] = 'POBLACION_COMPARTIDA_AGREGADA_V1';
            $compartidas[] = $base;
            $actividades = array_values(array_filter($actividades, fn ($a) => ! in_array($a['id'], $ids, true)));
        }
        $actividades = array_merge($actividades, $compartidas);
        $rooms = $this->db->table('core.ambiente as a')->join('gestion_horarios.ambiente_sede as sa', 'sa.id_ambiente', '=', 'a.id_ambiente')->orderBy('a.id_ambiente')->get(['a.*', 'sa.sede']);
        $ambientes = $rooms->map(fn ($r) => ['id' => (string) $r->id_ambiente, 'codigo' => $r->codigo, 'nombre' => $r->nombre, 'tipo' => strtoupper($r->tipo) === 'LABORATORIO' ? 'LAB' : strtoupper($r->tipo), 'capacidad' => (int) $r->capacidad, 'activo' => strtoupper($r->estado) === 'ACTIVO', 'sede_id' => $r->sede])->all();
        $entrada = (new MotorSedes($this->db))->completarEntrada($periodo, $cal, $ambientes, $secs, $actividades, array_values(array_unique(array_filter(array_column($actividades, 'docente_id')))));
        $entrada['metadatos']['vacantes'] = $this->db->table('gestion_horarios.vacante_sede')->where('id_periodo', $periodo)->orderBy('id_curso_plan')->orderBy('sede')->orderBy('tipo')->get()->map(fn ($v) => (array) $v)->all();

        return $entrada;
    }
}
