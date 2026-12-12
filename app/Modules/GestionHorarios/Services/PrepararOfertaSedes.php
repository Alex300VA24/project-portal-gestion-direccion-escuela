<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use App\Modules\GestionHorarios\Contracts\ProveedorDemandaAcademica;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

final class PrepararOfertaSedes
{
    public const CAPACIDAD_LAB_DEFAULT = 20;

    public function __construct(private readonly ConnectionInterface $db) {}

    public function guardar(User $usuario, int $periodo, string $sede, array $filas): void
    {
        PlanificacionSedes::administrar($usuario);
        abort_unless(isset(PlanificacionSedes::SEDES[$sede]), 422);
        $this->db->transaction(function () use ($periodo, $sede, $filas) {
            abort_unless($this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first(), 404);
            foreach ($filas as $id => $fila) {
                $curso = ContextoAcademicoHorarios::curso((int) $id);
                if (filter_var($fila['demanda'] ?? null, FILTER_VALIDATE_INT) === false || (int) $fila['demanda'] < 0) {
                    PlanificacionSedes::rechazar('Ingrese una demanda entera no negativa.');
                }
                $tipo = $fila['tipo'] ?? 'REGULAR';
                if (! in_array($tipo, ['REGULAR', 'REPETICION'], true)) {
                    PlanificacionSedes::rechazar('Tipo de oferta inválido.');
                }
                $clave = ['id_periodo' => $periodo, 'id_curso_plan' => (int) $id, 'sede' => $sede, 'tipo' => $tipo];
                $anterior = $this->db->table('gestion_horarios.vacante_sede')->where($clave)->first();
                if ($anterior && isset($fila['version']) && (int) $fila['version'] !== (int) $anterior->version) {
                    PlanificacionSedes::rechazar('La demanda cambió. Actualice la tabla antes de guardar.');
                }
                $lab = (int) $curso->horas_laboratorio > 0 ? self::CAPACIDAD_LAB_DEFAULT : null;
                $ciclo = $tipo === 'REPETICION' ? (int) ($fila['ciclo_asistente'] ?? 0) : null;
                if ($tipo === 'REPETICION' && ($ciclo < 1 || $ciclo > 10)) {
                    PlanificacionSedes::rechazar('Indique el ciclo asistente del curso de repetición.');
                }
                $this->db->table('gestion_horarios.vacante_sede')->updateOrInsert($clave, [
                    'demanda' => (int) $fila['demanda'], 'vacantes' => (int) $fila['demanda'], 'capacidad' => null,
                    'capacidad_lab' => $lab === '' || $lab === null ? null : (int) $lab, 'ciclo_asistente' => $ciclo,
                    'origen' => $anterior?->demanda_importada !== null ? 'IMPORTADA_AJUSTADA' : 'MANUAL', 'version' => ($anterior?->version ?? 0) + 1]);
            }
        });
    }

    public function importar(User $usuario, int $periodo, string $sede, bool $sobrescribir): array
    {
        PlanificacionSedes::administrar($usuario);
        abort_unless(isset(PlanificacionSedes::SEDES[$sede]), 422);
        $escuelas = ContextoAcademicoHorarios::escuelas();
        if (count($escuelas) !== 1) {
            PlanificacionSedes::rechazar('No se encontró el contexto académico de Informática.');
        }
        try {
            $captura = app(ProveedorDemandaAcademica::class)->obtener($escuelas[0], $periodo);
        } catch (QueryException|\RuntimeException $error) {
            report($error);
            PlanificacionSedes::rechazar('No se pudo consultar la demanda de Prematrícula. Puede continuar con el registro manual.');
        }
        if (($captura['periodo'] ?? null) !== $periodo || ($captura['escuela'] ?? null) !== $escuelas[0]) {
            PlanificacionSedes::rechazar('La captura de Prematrícula pertenece a otro contexto.');
        }
        $this->db->transaction(function () use ($captura, $periodo, $sede, $sobrescribir) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            foreach ($captura['cursos'] as $fila) {
                $curso = ContextoAcademicoHorarios::curso((int) $fila['id_curso_plan']);
                $clave = ['id_periodo' => $periodo, 'id_curso_plan' => (int) $fila['id_curso_plan'], 'sede' => $sede, 'tipo' => 'REGULAR'];
                $actual = $this->db->table('gestion_horarios.vacante_sede')->where($clave)->first();
                if ($actual && ! $sobrescribir) {
                    PlanificacionSedes::rechazar('Ya hay ajustes guardados. Confirme la sustitución antes de importar.');
                }
                $this->db->table('gestion_horarios.vacante_sede')->updateOrInsert($clave, [
                    'demanda' => (int) $fila['total'], 'demanda_importada' => (int) $fila['total'],
                    'vacantes' => (int) $fila['total'], 'capacidad' => null,
                    'capacidad_lab' => (int) $curso->horas_laboratorio > 0 ? self::CAPACIDAD_LAB_DEFAULT : null,
                    'origen' => 'PREMATRICULA', 'fuente' => json_encode($captura, JSON_THROW_ON_ERROR), 'version' => ($actual?->version ?? 0) + 1]);
            }
        });

        return $captura;
    }

    public static function codigo(int $indice): string
    {
        $codigo = '';
        do {
            $codigo = chr(65 + $indice % 26).$codigo;
            $indice = intdiv($indice, 26) - 1;
        } while ($indice >= 0);

        return $codigo;
    }

    public function dimensionar(User $usuario, int $periodo, string $sede, array $cursos, ?string $tipo = null): void
    {
        PlanificacionSedes::administrar($usuario);
        $this->db->transaction(function () use ($periodo, $sede, $cursos, $tipo) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            // Consultar el inventario de la sede una vez por dimensionamiento.
            $aulaFisica = $this->aforoAmbiente($sede, ['AULA']);
            $labFisico = $this->aforoAmbiente($sede, ['LAB', 'LABORATORIO']);
            foreach ($cursos as $id) {
                $curso = ContextoAcademicoHorarios::curso((int) $id);
                $v = $this->db->table('gestion_horarios.vacante_sede')->where('id_periodo', $periodo)->where('id_curso_plan', $id)->where('sede', $sede)->when($tipo !== null, fn ($q) => $q->where('tipo', $tipo))->get();
                if ($v->isEmpty()) {
                    PlanificacionSedes::rechazar('Guarde primero la demanda del curso '.$curso->nombre.'.');
                }
                foreach ($v as $oferta) {
                    $poblacion = (int) $oferta->demanda;
                    $capacidad = $poblacion > 0 ? $this->capacidadSeccion($sede, $curso, $aulaFisica, $labFisico) : null;
                    $lab = (int) $curso->horas_laboratorio > 0 ? self::CAPACIDAD_LAB_DEFAULT : null;
                    $n = $poblacion > 0 ? (int) ceil($poblacion / $capacidad) : 0;
                    $this->db->table('gestion_horarios.vacante_sede')->where('id_periodo', $periodo)->where('id_curso_plan', $id)->where('sede', $sede)->where('tipo', $oferta->tipo)->update(['capacidad' => $capacidad, 'capacidad_lab' => $lab, 'vacantes' => $poblacion]);
                    if ($n > 100) {
                        PlanificacionSedes::rechazar('Revise la capacidad: el curso necesita más de 100 secciones.');
                    }
                    $existentes = $this->db->table('gestion_horarios.seccion_planificada')->where('id_periodo', $periodo)->where('id_curso_plan', $id)->where('sede', $sede)->where('tipo', $oferta->tipo)->get()->keyBy('codigo');
                    $codigos = [];
                    for ($k = 0; $k < $n; $k++) {
                        $codigo = self::codigo($k);
                        $codigos[] = $codigo;
                        $anterior = $existentes->get($codigo);
                        $sid = $anterior?->id ?? (string) Str::uuid();
                        $tam = intdiv($poblacion, $n) + ($k < $poblacion % $n ? 1 : 0);
                        $datos = ['id_periodo' => $periodo, 'id_curso_plan' => $id, 'sede' => $sede, 'codigo' => $codigo, 'tipo' => $oferta->tipo, 'poblacion' => $tam, 'capacidad' => $capacidad, 'capacidad_lab' => $lab, 'ciclo_asistente' => $oferta->ciclo_asistente, 'activa' => true];
                        $this->db->table('gestion_horarios.seccion_planificada')->updateOrInsert(['id' => $sid], $datos);
                        $this->actividades($sid, $curso, $tam, $lab, $labFisico);
                    }
                    $this->db->table('gestion_horarios.seccion_planificada')->whereIn('id', $existentes->pluck('id'))->whereNotIn('codigo', $codigos)->update(['activa' => false]);
                }
            }
        });
    }

    private function aforoAmbiente(string $sede, array $tipos): int
    {
        return (int) $this->db->table('core.ambiente as a')
            ->join('gestion_horarios.ambiente_sede as sa', 'sa.id_ambiente', '=', 'a.id_ambiente')
            ->where('sa.sede', $sede)->whereRaw('upper(a.estado) = ?', ['ACTIVO'])
            ->whereIn($this->db->raw('upper(a.tipo)'), $tipos)->max('a.capacidad');
    }

    private function capacidadSeccion(string $sede, object $curso, ?int $aula = null, ?int $lab = null): int
    {
        $aula ??= $this->aforoAmbiente($sede, ['AULA']);
        $lab ??= $this->aforoAmbiente($sede, ['LAB', 'LABORATORIO']);
        if ((int) $curso->horas_laboratorio > 0 && $lab < 1) {
            PlanificacionSedes::rechazar('No hay laboratorios activos configurados para la sede '.PlanificacionSedes::SEDES[$sede].'.');
        }
        if ((int) $curso->horas_teoria > 0 || (int) $curso->horas_practica > 0) {
            if ($aula < 1) {
                PlanificacionSedes::rechazar('No hay aulas activas configuradas para la sede '.PlanificacionSedes::SEDES[$sede].'.');
            }
            return $aula;
        }
        if ($lab > 0 && (int) $curso->horas_laboratorio > 0) {
            return min(self::CAPACIDAD_LAB_DEFAULT, $lab);
        }
        PlanificacionSedes::rechazar('Revise las horas curriculares de '.$curso->nombre.'.');
    }

    private function actividades(string $seccion, object $curso, int $poblacion, ?int $limite, ?int $labFisico = null): void
    {
        if ($labFisico === null) {
            $s = $this->db->table('gestion_horarios.seccion_planificada')->where('id', $seccion)->first();
            $labFisico = $this->aforoAmbiente($s->sede, ['LAB', 'LABORATORIO']);
        }
        $aforo = min(self::CAPACIDAD_LAB_DEFAULT, $labFisico);
        $existentes = $this->db->table('gestion_horarios.actividad_planificada')->where('seccion', $seccion)->get()->keyBy(fn ($a) => $a->tipo.':'.$a->grupo);
        if ((int) $curso->horas_laboratorio > 0 && $aforo < 1) {
            PlanificacionSedes::rechazar('Registre un laboratorio activo en la sede para '.$curso->nombre.'.');
        }
        $esperadas = [];
        foreach (['T' => 'horas_teoria', 'P' => 'horas_practica', 'LAB' => 'horas_laboratorio'] as $tipo => $campo) {
            if ((float) $curso->$campo !== (float) (int) $curso->$campo) {
                PlanificacionSedes::rechazar('Las horas de '.$curso->nombre.' ('.$tipo.') no corresponden a los bloques enteros configurados. Revise el currículo y el calendario.');
            }
            $horas = (int) $curso->$campo;
            if (! $horas) {
                continue;
            }
            $cantidad = $tipo === 'LAB' ? (int) ceil($poblacion / $aforo) : 1;
            for ($g = 0; $g < $cantidad; $g++) {
                $grupo = $tipo === 'LAB' ? 'L'.($g + 1) : 'GENERAL';
                $actual = $existentes->get($tipo.':'.$grupo);
                $aid = $actual?->id ?? (string) Str::uuid();
                $duraciones = $actual ? json_decode($actual->duraciones, true, 512, JSON_THROW_ON_ERROR) : [];
                if (array_sum($duraciones) !== $horas || ! $duraciones || count(array_filter($duraciones, fn ($n) => ! is_int($n) || $n < 1))) {
                    $duraciones = [$horas];
                }
                $esperadas[] = $aid;
                $this->db->table('gestion_horarios.actividad_planificada')->updateOrInsert(['id' => $aid], [
                    'seccion' => $seccion, 'tipo' => $tipo, 'horas' => $horas, 'duraciones' => json_encode($duraciones), 'grupo' => $grupo,
                    'poblacion' => intdiv($poblacion, $cantidad) + ($g < $poblacion % $cantidad ? 1 : 0)]);
            }
        }
        $obsoletas = $this->db->table('gestion_horarios.actividad_planificada')->where('seccion', $seccion)->whereNotIn('id', $esperadas);
        if ((clone $obsoletas)->whereNotNull('docente')->exists()) {
            PlanificacionSedes::rechazar('El recálculo afecta grupos con docentes asignados. Retire esas asignaciones antes de reducir grupos.');
        }
        $obsoletas->delete();
    }

    public function editarSeccion(User $usuario, string $id, string $codigo, int $poblacion, int $capacidad): void
    {
        PlanificacionSedes::administrar($usuario);
        $this->db->transaction(function () use ($id, $codigo, $poblacion, $capacidad) {
            $s = $this->db->table('gestion_horarios.seccion_planificada')->where('id', $id)->lockForUpdate()->first();
            abort_unless($s, 404);
            if (! preg_match('/^[A-Z]{1,8}$/D', $codigo) || $poblacion < 1 || $capacidad < $poblacion) {
                PlanificacionSedes::rechazar('Código, población o capacidad de sección inválidos.');
            }
            $curso = ContextoAcademicoHorarios::curso($s->id_curso_plan);
            $this->db->table('gestion_horarios.seccion_planificada')->where('id', $id)->update(['codigo' => $codigo, 'poblacion' => $poblacion, 'capacidad' => $capacidad]);
            $this->actividades($id, $curso, $poblacion, $s->capacidad_lab);
        });
    }

    public function asignar(User $usuario, int $periodo, array $ids, ?int $docente): void
    {
        PlanificacionSedes::administrar($usuario);
        if ($docente) {
            (new PlanificacionSedes($this->db))->autorizarDocente($usuario, $docente);
        }
        $this->db->transaction(function () use ($periodo, $ids, $docente) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            $acts = $this->db->table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('s.id_periodo', $periodo)->whereIn('a.id', $ids)->get(['a.id', 's.id_curso_plan', 's.sede']);
            if ($acts->count() !== count(array_unique($ids)) || ! $ids) {
                PlanificacionSedes::rechazar('Seleccione actividades de este periodo.');
            }
            foreach ($acts as $a) {
                ContextoAcademicoHorarios::curso($a->id_curso_plan);
            }
            // La asignación precede a la declaración de disponibilidad; H24 se verifica al generar.
            $compartidas = $this->db->table('gestion_horarios.actividad_planificada')->whereIn('id', $ids)->whereNotNull('compartida')->pluck('compartida');
            $otras = $this->db->table('gestion_horarios.actividad_planificada')->whereIn('compartida', $compartidas)->pluck('id')->all();
            $this->db->table('gestion_horarios.actividad_planificada')->whereIn('id', array_unique(array_merge($ids, $otras)))->update(['docente' => $docente]);
        });
    }

    public function copiarAsignaciones(User $usuario, string $origen, array $destinos): void
    {
        PlanificacionSedes::administrar($usuario);
        $fuente = $this->db->table('gestion_horarios.actividad_planificada')->where('seccion', $origen)->get();
        $seccionFuente = $this->db->table('gestion_horarios.seccion_planificada')->where('id', $origen)->first();
        abort_unless($seccionFuente, 404);
        ContextoAcademicoHorarios::curso($seccionFuente->id_curso_plan);
        if ($fuente->isEmpty()) {
            PlanificacionSedes::rechazar('La sección de origen no tiene actividades.');
        }
        $this->db->transaction(function () use ($usuario, $fuente, $destinos) {
            foreach ($destinos as $id) {
                $s = $this->db->table('gestion_horarios.seccion_planificada')->where('id', $id)->first();
                abort_unless($s, 404);
                $actual = $this->db->table('gestion_horarios.actividad_planificada')->where('seccion', $id)->get();
                foreach ($actual as $a) {
                    $f = $fuente->first(fn ($f) => $f->tipo === $a->tipo && $f->grupo === $a->grupo && $f->horas === $a->horas);
                    if (! $f) {
                        PlanificacionSedes::rechazar('Las actividades de las secciones no son compatibles para copiar.');
                    }
                    $this->asignar($usuario, $s->id_periodo, [$a->id], $f->docente);
                }
            }
        });
    }

    public function compartir(User $usuario, int $periodo, array $ids, bool $unir): void
    {
        PlanificacionSedes::administrar($usuario);
        $this->db->transaction(function () use ($periodo, $ids, $unir) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $periodo)->lockForUpdate()->first();
            $filas = $this->db->table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('s.id_periodo', $periodo)->where('s.activa', true)->whereIn('a.id', $ids)->orderBy('a.id')->get(['a.*', 's.id_curso_plan', 's.sede', 's.tipo as oferta']);
            if ($filas->count() !== count(array_unique($ids)) || $filas->isEmpty()) {
                PlanificacionSedes::rechazar('Seleccione actividades vigentes del periodo.');
            }
            foreach ($filas as $a) {
                ContextoAcademicoHorarios::curso($a->id_curso_plan);
            }
            if (! $unir) {
                $grupos = $filas->pluck('compartida')->filter()->unique();
                $this->db->table('gestion_horarios.actividad_planificada')->whereIn('compartida', $grupos)->update(['compartida' => null, 'participantes' => '[]']);

                return;
            }
            $primera = $filas->first();
            if ($filas->count() < 2 || $filas->pluck('seccion')->unique()->count() !== $filas->count()) {
                PlanificacionSedes::rechazar('Seleccione actividades de al menos dos secciones distintas.');
            }
            foreach ($filas as $a) {
                if (! in_array($a->tipo, ['T', 'P'], true) || $a->oferta !== 'REGULAR' || $a->compartida || ! $a->docente ||
                   $a->tipo !== $primera->tipo || $a->id_curso_plan !== $primera->id_curso_plan || $a->sede !== $primera->sede || $a->docente !== $primera->docente || $a->duraciones !== $primera->duraciones) {
                    PlanificacionSedes::rechazar('Comparta teoría o práctica del mismo curso, sede, docente y distribución de horas; quite primero cualquier agrupación anterior.');
                }
            }
            $this->db->table('gestion_horarios.actividad_planificada')->whereIn('id', $ids)->update(['compartida' => (string) Str::uuid(), 'participantes' => json_encode($filas->pluck('seccion')->all())]);
        });
    }

    public function copiarPeriodo(User $usuario, int $origen, int $destino, string $sede): void
    {
        PlanificacionSedes::administrar($usuario);
        if ($origen === $destino) {
            PlanificacionSedes::rechazar('Seleccione un periodo de origen distinto.');
        }
        $this->db->transaction(function () use ($usuario, $origen, $destino, $sede) {
            $secciones = $this->db->table('gestion_horarios.seccion_planificada')->where('id_periodo', $destino)->where('sede', $sede)->where('activa', true)->get();
            if ($secciones->isEmpty()) {
                PlanificacionSedes::rechazar('Prepare primero las secciones del periodo de destino.');
            }
            foreach ($secciones as $s) {
                ContextoAcademicoHorarios::curso($s->id_curso_plan);
                $fuente = $this->db->table('gestion_horarios.seccion_planificada')->where('id_periodo', $origen)->where('id_curso_plan', $s->id_curso_plan)->where('sede', $sede)->where('codigo', $s->codigo)->where('tipo', $s->tipo)->where('activa', true)->value('id');
                if (! $fuente) {
                    PlanificacionSedes::rechazar('El periodo de origen no contiene una sección compatible con '.$s->codigo.'.');
                }
                $this->copiarAsignaciones($usuario, $fuente, [$s->id]);
            }
        });
    }

    public function distribuirHoras(User $usuario, string $actividad, array $duraciones): void
    {
        PlanificacionSedes::administrar($usuario);
        $a = $this->db->table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('a.id', $actividad)->first(['a.*', 's.id_curso_plan', 's.id_periodo']);
        abort_unless($a, 404);
        ContextoAcademicoHorarios::curso($a->id_curso_plan);
        if (! $duraciones || array_sum($duraciones) !== $a->horas || count($duraciones) > 12 || count(array_filter($duraciones, fn ($n) => ! is_int($n) || $n < 1))) {
            PlanificacionSedes::rechazar('La suma de las sesiones debe conservar las horas académicas de la actividad.');
        }
        $this->db->transaction(function () use ($a, $duraciones) {
            $this->db->table('core.periodo_academico')->where('id_periodo', $a->id_periodo)->lockForUpdate()->first();
            $q = $this->db->table('gestion_horarios.actividad_planificada');
            $a->compartida ? $q->where('compartida', $a->compartida) : $q->where('id', $a->id);
            $q->update(['duraciones' => json_encode(array_values($duraciones))]);
        });
    }
}
