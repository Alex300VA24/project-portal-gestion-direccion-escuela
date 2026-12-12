<?php

namespace App\Modules\GestionHorarios\Services;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Collection;

/** Adapta la instantánea persistida a los exportadores y cuadrículas institucionales. */
final class PresentacionPropuesta
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function datos(array $propuesta, array $filtros = []): array
    {
        $e = $propuesta['entrada'];
        $r = $propuesta['resultado'];
        $secciones = array_column($e['secciones'], null, 'id');
        $actividades = array_column($e['actividades'], null, 'id');
        $ambientes = array_column($e['ambientes'], null, 'id');
        $profesores = array_column($e['docentes'], null, 'id');
        $planes = $this->db->table('core.plan_estudios as p')->join('core.escuela_profesional as es', 'es.id_escuela', '=', 'p.id_escuela')->join('core.facultad as f', 'f.id_facultad', '=', 'es.id_facultad')->whereIn('p.id_plan', array_column($e['secciones'], 'plan_id'))->get(['p.id_plan', 'p.nombre', 'es.nombre as escuela', 'f.nombre as facultad'])->keyBy('id_plan');
        $sesiones = [];
        $docentes = [];
        foreach ($r['sesiones'] ?? [] as $s) {
            $a = $actividades[$s['actividad_id']] ?? null;
            if (! $a || ! isset($secciones[$a['seccion_id']])) {
                continue;
            }
            foreach ($a['secciones_participantes'] ?? [$a['seccion_id']] as $participante) {
                $sec = $secciones[$participante];
                $contextoSeccion = $sec;
                $contextoSeccion['ciclo'] = $a['repeticion'] ? ($a['ciclo_asistente'] ?? $sec['ciclo']) : $sec['ciclo'];
                foreach (['sede' => 'sede_id', 'ciclo' => 'ciclo', 'seccion' => 'id'] as $f => $campo) {
                    if (($filtros[$f] ?? '') !== '' && (string) $contextoSeccion[$campo] !== (string) $filtros[$f]) {
                        continue 2;
                    }
                }
                if (($filtros['docente'] ?? '') !== '' && (string) $a['docente_id'] !== (string) $filtros['docente']) {
                    continue;
                }
                if (($filtros['ambiente'] ?? '') !== '' && (string) $s['ambiente_id'] !== (string) $filtros['ambiente']) {
                    continue;
                }
                $p = $planes->get($sec['plan_id']);
                $nombre = $profesores[$a['docente_id']]['nombre'] ?? 'Pendiente';
                $docentes[$a['id']] = collect([(object) ['nombres' => $nombre, 'apellido_paterno' => '', 'apellido_materno' => '']]);
                $sesiones[] = (object) [
                    'id_detalle' => $s['sesion_motor'], 'id_actividad' => $a['id'], 'id_plan' => $sec['plan_id'],
                    'plan_nombre' => $p?->nombre ?? $sec['plan_id'], 'escuela_nombre' => ($p?->escuela ?? '').' · '.PlanificacionSedes::SEDES[$sec['sede_id']].($a['repeticion'] ? ' · Repetición' : ''),
                    'facultad_nombre' => $p?->facultad ?? '', 'sede' => $sec['sede_id'], 'ciclo' => $contextoSeccion['ciclo'], 'ciclo_curricular' => $sec['ciclo'], 'seccion' => $sec['etiqueta'], 'tipo_oferta' => $a['repeticion'] ? 'REPETICION' : 'REGULAR',
                    'id_seccion' => $sec['id'], 'curso_codigo' => $sec['curso_codigo'], 'curso_nombre' => $sec['nombre'],
                    'tipo_actividad' => ['T' => 'TEORIA', 'P' => 'PRACTICA', 'LAB' => 'LABORATORIO'][$a['tipo']],
                    'grupo_actividad' => $a['subgrupo'] ?? '', 'dia_semana' => $s['dia'],
                    'hora_inicio' => sprintf('%02d:00', $s['inicio']), 'hora_fin' => sprintf('%02d:00', $s['fin']),
                    'id_ambiente' => $s['ambiente_id'], 'ambiente' => ($ambientes[$s['ambiente_id']]['codigo'] ?? '').' · '.($ambientes[$s['ambiente_id']]['nombre'] ?? ''),
                    'ambiente_codigo' => $ambientes[$s['ambiente_id']]['codigo'] ?? '', 'ambiente_nombre' => $ambientes[$s['ambiente_id']]['nombre'] ?? '',
                    'docente' => $nombre, 'id_docente' => $a['docente_id'], 'nombres' => $nombre, 'apellido_paterno' => '', 'apellido_materno' => '',
                    'ambito' => 'CONJUNTO', 'version' => $propuesta['registro']->version,
                ];
            }
        }
        $bloques = collect($e['configuracion']['calendario']['bloques_hora_base'] ?? [])->map(fn ($b) => (object) ['hora_inicio' => sprintf('%02d:00', $b['inicio']), 'hora_fin' => sprintf('%02d:00', $b['fin'])]);

        return ['sesiones' => collect($sesiones), 'docentes' => $docentes, 'bloquesPeriodo' => $bloques,
            'periodoSeleccionado' => $this->db->table('core.periodo_academico')->where('id_periodo', $propuesta['registro']->id_periodo)->first(),
            'seleccion' => $propuesta['registro'], 'formatoAcademico' => true];
    }

    public function publicadas(int $periodo): Collection
    {
        return $this->db->table('gestion_horarios.propuesta_sedes as p')->join('gestion_horarios.horario as h', 'h.id_horario', '=', 'p.id_horario')->where('h.estado', 'PUBLICADO')->whereNotNull('h.publicado_en')->where('p.id_periodo', $periodo)->pluck('p.id')->flatMap(fn ($id) => $this->datos((new PropuestasHorarios($this->db))->leer($id))['sesiones']);
    }
}
