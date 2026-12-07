<?php

namespace App\Modules\GestionMatriculas\Services;

use App\Modules\GestionMatriculas\Support\Catalogos;
use App\Modules\GestionMatriculas\Support\Periodos;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Casos de matrícula no regular: estudiantes que llevan un curso por segunda vez o más. Salen de la
 * propia matrícula (se detectan solos) o se registran a mano, y cada uno tiene su bitácora.
 */
final class CasosNoRegulares
{
    private const NOMBRE = "concat_ws(' ', p.apellido_paterno, p.apellido_materno, p.nombres)";

    /**
     * Casos con los datos del estudiante y del curso.
     *
     * @param  array{periodo?: ?int, estado?: ?string, curso?: ?int, veces?: ?int, buscar?: ?string}  $filtros
     * @return Collection<int, object>
     */
    public function listar(array $filtros = []): Collection
    {
        return $this->consulta($filtros)->get();
    }

    public function paginar(array $filtros): LengthAwarePaginator
    {
        return $this->consulta($filtros)->paginate(20)->withQueryString();
    }

    private function consulta(array $filtros): Builder
    {
        $consulta = DB::table('gestion_matriculas.caso_no_regular as c')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
            ->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'c.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 'c.id_periodo')
            ->selectRaw('c.*, e.codigo_universitario as codigo, '.self::NOMBRE.' as nombre, cu.nombre as curso, cu.codigo as codigo_curso, cp.ciclo, pa.codigo as periodo, '
                .'(select count(*) from gestion_matriculas.bitacora_caso b where b.id_caso = c.id_caso and b.automatica = false) as entradas')
            ->orderByRaw("case c.estado when 'Riesgo alto' then 0 when 'Sin contacto' then 1 when 'En seguimiento' then 2 else 3 end")
            ->orderByDesc('c.veces')
            ->orderBy('nombre')
            ->orderBy('c.id_caso');

        if (! empty($filtros['periodo'])) {
            $consulta->where('c.id_periodo', $filtros['periodo']);
        }
        if (! empty($filtros['estado'])) {
            $consulta->where('c.estado', $filtros['estado']);
        }
        if (! empty($filtros['curso'])) {
            $consulta->where('c.id_curso_plan', $filtros['curso']);
        }
        if (! empty($filtros['veces'])) {
            $consulta->where('c.veces', $filtros['veces']);
        }
        if (! empty($filtros['buscar'])) {
            $texto = '%'.mb_strtolower(trim($filtros['buscar'])).'%';
            $consulta->where(fn ($q) => $q->whereRaw('lower(e.codigo_universitario) like ?', [$texto])
                ->orWhereRaw('lower('.self::NOMBRE.') like ?', [$texto])
                ->orWhereRaw('lower(cu.nombre) like ?', [$texto]));
        }

        return $consulta;
    }

    public function caso(int $id): ?object
    {
        $periodo = DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $id)->value('id_periodo');

        return $periodo ? $this->listar(['periodo' => $periodo])->firstWhere('id_caso', $id) : null;
    }

    /** Casos de un estudiante en cualquier período. */
    public function deEstudiante(string $codigo): Collection
    {
        return $this->listar(['buscar' => $codigo])->where('codigo', $codigo)->values();
    }

    /** Cursos del plan, para el formulario de registro manual. */
    public function cursosDelPlan(): Collection
    {
        return DB::table('core.curso_plan as cp')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->orderBy('cp.ciclo')->orderBy('cu.nombre')
            ->get(['cp.id_curso_plan', 'cp.ciclo', 'cu.codigo', 'cu.nombre']);
    }

    public function estudiantePorCodigo(string $codigo): ?object
    {
        return DB::table('core.estudiante as e')
            ->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')
            ->where('e.codigo_universitario', $codigo)
            ->selectRaw('e.id_estudiante, e.codigo_universitario as codigo, '.self::NOMBRE.' as nombre')
            ->first();
    }

    /**
     * Registra a mano un estudiante en matrícula no regular. Falla si el caso ya existe.
     *
     * @param  array{codigo: string, id_curso_plan: int, veces: int, motivo: string}  $datos
     */
    public function registrar(array $datos, int $idUsuario, int $idPeriodo): int
    {
        $estudiante = $this->estudiantePorCodigo($datos['codigo']);
        if (! $estudiante) {
            throw new InvalidArgumentException('No existe un estudiante con ese código universitario.');
        }
        $veces = (int) $datos['veces'];
        $existe = DB::table('gestion_matriculas.caso_no_regular')
            ->where(['id_estudiante' => $estudiante->id_estudiante, 'id_curso_plan' => $datos['id_curso_plan'], 'id_periodo' => $idPeriodo])->exists();
        if ($existe) {
            throw new InvalidArgumentException('Ese estudiante ya está registrado en este curso y período.');
        }

        return DB::transaction(function () use ($datos, $estudiante, $veces, $idUsuario, $idPeriodo) {
            $id = DB::table('gestion_matriculas.caso_no_regular')->insertGetId([
                'id_estudiante' => $estudiante->id_estudiante,
                'id_periodo' => $idPeriodo,
                'id_curso_plan' => $datos['id_curso_plan'],
                'veces' => $veces,
                'motivo' => $datos['motivo'],
                'estado' => Catalogos::estadoInicial($veces),
                'origen' => 'manual',
                'registrado_por' => $idUsuario,
            ], 'id_caso');
            $curso = DB::table('core.curso_plan as cp')->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')->where('cp.id_curso_plan', $datos['id_curso_plan'])->value('cu.nombre');
            $this->entradaAutomatica($id, $datos['motivo'], 'Alumno registrado en matrícula no regular', "Se registra a {$estudiante->nombre} en {$curso} ({$veces}.ª matrícula).", 'Registro manual', $idUsuario);

            return $id;
        });
    }

    /** @param  array{estado?: string, motivo?: string}  $cambios */
    public function actualizar(int $id, array $cambios): void
    {
        $permitidos = array_intersect_key($cambios, ['estado' => 1, 'motivo' => 1]);
        if ($permitidos !== []) {
            DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $id)->update($permitidos);
        }
    }

    public function eliminar(int $id): void
    {
        DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $id)->delete();
    }

    /**
     * Crea los casos que salen de la matrícula del período: cada curso que el estudiante ya
     * desaprobó antes y vuelve a llevar. No toca los casos que ya existen.
     *
     * @return int casos nuevos
     */
    public function detectarDesdeMatricula(int $idPeriodo, int $idUsuario): int
    {
        $candidatos = DB::select(<<<'SQL'
            SELECT x.id_estudiante, x.id_curso_plan, x.veces
            FROM (
                SELECT m.id_estudiante, s.id_curso_plan,
                       1 + (
                           SELECT count(*) FROM gestion_matriculas.v_historial_academico h
                           JOIN core.periodo_academico ph ON ph.id_periodo = h.id_periodo
                           WHERE h.id_estudiante = m.id_estudiante AND h.id_curso_plan = s.id_curso_plan
                             AND ph.fecha_inicio < pa.fecha_inicio AND h.condicion = 'Desaprobado'
                       ) AS veces
                FROM gestion_matriculas.matricula m
                JOIN gestion_matriculas.matricula_detalle d ON d.id_matricula = m.id_matricula
                JOIN core.seccion s ON s.id_seccion = d.id_seccion
                JOIN core.periodo_academico pa ON pa.id_periodo = s.id_periodo
                WHERE s.id_periodo = ? AND m.estado <> 'Anulada' AND d.estado = 'Matriculado'
            ) x
            WHERE x.veces >= 2
            SQL, [$idPeriodo]);

        $nuevos = 0;
        $codigoPeriodo = Periodos::codigo($idPeriodo);
        foreach ($candidatos as $c) {
            $existe = DB::table('gestion_matriculas.caso_no_regular')
                ->where(['id_estudiante' => $c->id_estudiante, 'id_curso_plan' => $c->id_curso_plan, 'id_periodo' => $idPeriodo])->exists();
            if ($existe) {
                continue;
            }
            DB::transaction(function () use ($c, $idPeriodo, $idUsuario, $codigoPeriodo) {
                $veces = (int) $c->veces;
                $id = DB::table('gestion_matriculas.caso_no_regular')->insertGetId([
                    'id_estudiante' => $c->id_estudiante, 'id_periodo' => $idPeriodo, 'id_curso_plan' => $c->id_curso_plan,
                    'veces' => $veces, 'motivo' => 'Sin definir', 'estado' => Catalogos::estadoInicial($veces),
                    'origen' => 'matricula', 'registrado_por' => $idUsuario,
                ], 'id_caso');
                $this->entradaAutomatica($id, 'Sin definir', "Matrícula en {$veces}.ª vez registrada",
                    "El estudiante figura matriculado en este curso del período {$codigoPeriodo} y ya lo desaprobó antes. "
                    .($veces >= 3 ? 'Es su última oportunidad de aprobar el curso.' : 'Su aprobación depende de este período.'),
                    'Matrícula del período', $idUsuario);
            });
            $nuevos++;
        }

        return $nuevos;
    }

    /**
     * Cuántos casos hay por curso, con el índice sobre el total y cuántos ya se regularizaron.
     *
     * @param  Collection<int, object>  $casos
     * @return list<array{curso: string, ciclo: int, casos: int, indice: float, regularizados: int}>
     */
    public function porCurso(Collection $casos): array
    {
        $total = max($casos->count(), 1);

        return $casos->groupBy('curso')->map(fn (Collection $g, string $curso) => [
            'curso' => $curso,
            'ciclo' => (int) $g->first()->ciclo,
            'casos' => $g->count(),
            'indice' => round($g->count() / $total * 100, 1),
            'regularizados' => $g->where('estado', 'Regularizado')->count(),
        ])->sortByDesc('casos')->values()->all();
    }

    private function entradaAutomatica(int $idCaso, string $motivo, string $titulo, string $observacion, string $fuente, int $idUsuario): void
    {
        DB::table('gestion_matriculas.bitacora_caso')->insert([
            'id_caso' => $idCaso, 'categoria' => 'Administrativo', 'motivo' => $motivo, 'titulo' => $titulo,
            'observacion' => $observacion, 'fuente' => $fuente, 'automatica' => true, 'id_usuario' => $idUsuario,
        ]);
    }
}
