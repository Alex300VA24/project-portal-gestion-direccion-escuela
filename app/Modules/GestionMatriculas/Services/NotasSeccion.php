<?php

namespace App\Modules\GestionMatriculas\Services;

use App\Shared\Events\MatriculasOficialesModificadas;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * Registro de notas por sección. El docente califica cada componente de evaluación; la nota final de
 * cada estudiante es el promedio ponderado y se calcula cuando ya tiene todos los componentes. Cuando
 * el acta se cierra, las notas dejan de poder cambiarse.
 */
final class NotasSeccion
{
    /**
     * Secciones a cargo de un docente.
     *
     * @return Collection<int, object>
     */
    public function seccionesDelDocente(int $idDocente, ?int $idPeriodo = null): Collection
    {
        return DB::table('core.seccion as s')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 's.id_periodo')
            ->leftJoin('gestion_matriculas.acta_notas as a', 'a.id_seccion', '=', 's.id_seccion')
            ->where('s.id_docente_responsable', $idDocente)
            ->when($idPeriodo, fn ($q) => $q->where('s.id_periodo', $idPeriodo))
            ->orderByDesc('pa.fecha_inicio')->orderBy('cu.nombre')->orderBy('s.codigo')
            ->selectRaw("s.id_seccion, s.codigo as seccion, cu.codigo as codigo_curso, cu.nombre as curso, cp.ciclo, pa.codigo as periodo, coalesce(a.estado, 'Abierta') as acta, "
                .'(select count(*) from gestion_matriculas.matricula_detalle d join gestion_matriculas.matricula m on m.id_matricula = d.id_matricula '
                ."where d.id_seccion = s.id_seccion and m.estado <> 'Anulada' and d.estado = 'Matriculado') as estudiantes")
            ->get();
    }

    public function seccion(int $idSeccion): ?object
    {
        return DB::table('core.seccion as s')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->join('core.periodo_academico as pa', 'pa.id_periodo', '=', 's.id_periodo')
            ->leftJoin('gestion_matriculas.acta_notas as a', 'a.id_seccion', '=', 's.id_seccion')
            ->where('s.id_seccion', $idSeccion)
            ->selectRaw("s.id_seccion, s.id_docente_responsable, s.codigo as seccion, cu.codigo as codigo_curso, cu.nombre as curso, pa.codigo as periodo, coalesce(a.estado, 'Abierta') as acta")
            ->first();
    }

    /**
     * Componentes, estudiantes y notas de una sección.
     *
     * @return array{componentes: Collection<int, object>, estudiantes: Collection<int, object>, notas: array<int, array<int, string>>}
     */
    public function matriz(int $idSeccion): array
    {
        $componentes = DB::table('gestion_matriculas.componente_evaluacion')->where('id_seccion', $idSeccion)->orderBy('orden')->get();
        $estudiantes = DB::table('gestion_matriculas.matricula_detalle as d')
            ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'd.id_matricula')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'm.id_estudiante')
            ->join('core.persona as p', 'p.id_persona', '=', 'e.id_persona')
            ->where('d.id_seccion', $idSeccion)->where('m.estado', '<>', 'Anulada')->where('d.estado', 'Matriculado')
            ->selectRaw("d.id_detalle, d.nota_final, e.codigo_universitario as codigo, concat_ws(' ', p.apellido_paterno, p.apellido_materno, p.nombres) as nombre")
            ->orderBy('nombre')->get();

        $notas = [];
        $filas = DB::table('gestion_matriculas.nota')->whereIn('id_detalle', $estudiantes->pluck('id_detalle'))->get(['id_detalle', 'id_componente', 'valor']);
        foreach ($filas as $f) {
            $notas[$f->id_detalle][$f->id_componente] = rtrim(rtrim((string) $f->valor, '0'), '.');
        }

        return ['componentes' => $componentes, 'estudiantes' => $estudiantes, 'notas' => $notas];
    }

    /** Crea los componentes por defecto si la sección todavía no tiene criterios de evaluación. */
    public function crearComponentesBase(int $idSeccion, array $componentes): void
    {
        if (DB::table('gestion_matriculas.componente_evaluacion')->where('id_seccion', $idSeccion)->exists()) {
            throw new DomainException('La sección ya tiene componentes de evaluación.');
        }
        foreach (array_values($componentes) as $i => [$nombre, $peso]) {
            DB::table('gestion_matriculas.componente_evaluacion')->insert(['id_seccion' => $idSeccion, 'nombre' => $nombre, 'peso' => $peso, 'orden' => $i + 1]);
        }
    }

    /**
     * Guarda las notas del formulario y recalcula la nota final de cada estudiante.
     *
     * @param  array<int|string, array<int|string, mixed>>  $notas  [id_detalle => [id_componente => valor|null]]
     */
    public function guardar(int $idSeccion, array $notas, int $idUsuario, bool $notificarCambio = true): int
    {
        $this->exigirAbierta($idSeccion);
        $componentes = DB::table('gestion_matriculas.componente_evaluacion')->where('id_seccion', $idSeccion)->pluck('peso', 'id_componente');
        $detalles = DB::table('gestion_matriculas.matricula_detalle')->where('id_seccion', $idSeccion)->pluck('id_detalle')->all();
        $detallesTocados = [];

        $guardadas = DB::transaction(function () use ($notas, $idUsuario, $componentes, $detalles, &$detallesTocados): int {
            $guardadas = 0;
            foreach ($notas as $idDetalle => $porComponente) {
                $idDetalle = (int) $idDetalle;
                if (! in_array($idDetalle, $detalles, true)) {
                    throw new DomainException('Hay un estudiante que no pertenece a esta sección.');
                }
                $detalleTocado = false;
                foreach ($porComponente as $idComponente => $valor) {
                    $idComponente = (int) $idComponente;
                    if (! $componentes->has($idComponente)) {
                        throw new DomainException('Hay un componente que no pertenece a esta sección.');
                    }
                    $valor = is_string($valor) ? trim(str_replace(',', '.', $valor)) : $valor;
                    if ($valor === null || $valor === '') {
                        $borrado = DB::table('gestion_matriculas.nota')->where(['id_detalle' => $idDetalle, 'id_componente' => $idComponente])->delete();
                        if ($borrado > 0) {
                            $detalleTocado = true;
                        }

                        continue;
                    }
                    if (! is_numeric($valor) || (float) $valor < 0 || (float) $valor > 20) {
                        throw new DomainException('Las notas deben estar entre 0 y 20.');
                    }
                    DB::table('gestion_matriculas.nota')->updateOrInsert(
                        ['id_detalle' => $idDetalle, 'id_componente' => $idComponente],
                        ['valor' => round((float) $valor, 2), 'registrado_por' => $idUsuario, 'registrado_en' => now('America/Lima')->toIso8601String()],
                    );
                    $guardadas++;
                    $detalleTocado = true;
                }
                if ($detalleTocado) {
                    $detallesTocados[] = $idDetalle;
                }
                $this->recalcular($idDetalle, $componentes->all());
            }

            return $guardadas;
        });

        if ($notificarCambio && $detallesTocados !== []) {
            $contexto = DB::table('core.seccion as s')
                ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 's.id_curso_plan')
                ->join('core.plan_estudios as p', 'p.id_plan', '=', 'cp.id_plan')
                ->where('s.id_seccion', $idSeccion)
                ->first(['p.id_escuela', 's.id_periodo']);

            if ($contexto !== null) {
                $estudiantes = DB::table('gestion_matriculas.matricula_detalle as d')
                    ->join('gestion_matriculas.matricula as m', 'm.id_matricula', '=', 'd.id_matricula')
                    ->whereIn('d.id_detalle', array_values(array_unique($detallesTocados)))
                    ->distinct()
                    ->pluck('m.id_estudiante')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if ($estudiantes !== []) {
                    Event::dispatch(new MatriculasOficialesModificadas(
                        escuela: (int) $contexto->id_escuela,
                        periodo: (int) $contexto->id_periodo,
                        estudiantesIds: $estudiantes,
                        origen: 'gestion_matriculas.notas',
                        referencia: "SECCION-{$idSeccion}",
                    ));
                }
            }
        }

        return $guardadas;
    }

    /** Cierra el acta: exige que todos los estudiantes tengan todas sus notas. */
    public function cerrar(int $idSeccion, int $idUsuario): void
    {
        $this->exigirAbierta($idSeccion);
        $matriz = $this->matriz($idSeccion);
        if ($matriz['componentes']->isEmpty()) {
            throw new DomainException('La sección no tiene componentes de evaluación.');
        }
        $incompletos = $matriz['estudiantes']->filter(fn ($e) => $e->nota_final === null)->count();
        if ($incompletos > 0) {
            throw new DomainException("Faltan notas de {$incompletos} estudiante(s). Completa todos los componentes antes de cerrar el acta.");
        }
        DB::table('gestion_matriculas.acta_notas')->updateOrInsert(['id_seccion' => $idSeccion], ['estado' => 'Cerrada', 'cerrada_por' => $idUsuario, 'cerrada_en' => now()]);
    }

    /** Solo la dirección reabre un acta cerrada. */
    public function reabrir(int $idSeccion): void
    {
        DB::table('gestion_matriculas.acta_notas')->updateOrInsert(['id_seccion' => $idSeccion], ['estado' => 'Abierta', 'cerrada_por' => null, 'cerrada_en' => null]);
    }

    private function exigirAbierta(int $idSeccion): void
    {
        $estado = DB::table('gestion_matriculas.acta_notas')->where('id_seccion', $idSeccion)->value('estado');
        if ($estado === 'Cerrada') {
            throw new DomainException('El acta de esta sección está cerrada. Pide a la dirección que la reabra para cambiar notas.');
        }
    }

    /** @param  array<int, string|float>  $pesos [id_componente => peso] */
    private function recalcular(int $idDetalle, array $pesos): void
    {
        $valores = DB::table('gestion_matriculas.nota')->where('id_detalle', $idDetalle)->pluck('valor', 'id_componente');
        $completo = $pesos !== [] && count(array_diff_key($pesos, $valores->all())) === 0;
        $final = null;
        if ($completo) {
            $suma = 0.0;
            foreach ($pesos as $idComponente => $peso) {
                $suma += (float) $valores[$idComponente] * (float) $peso / 100;
            }
            $final = round($suma, 2);
        }
        DB::table('gestion_matriculas.matricula_detalle')->where('id_detalle', $idDetalle)->update(['nota_final' => $final]);
    }
}
