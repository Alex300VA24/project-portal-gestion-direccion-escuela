<?php

namespace App\Modules\GestionMatriculas\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Bitácora de seguimiento de cada caso: lo que se habló, acordó y cuándo se vuelve a revisar. */
final class BitacoraCasos
{
    /** @return Collection<int, object> entradas de todos los casos del estudiante, de la más reciente a la más antigua */
    public function deEstudiante(string $codigo, ?string $categoria = null): Collection
    {
        return DB::table('gestion_matriculas.bitacora_caso as b')
            ->join('gestion_matriculas.caso_no_regular as c', 'c.id_caso', '=', 'b.id_caso')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
            ->join('core.curso_plan as cp', 'cp.id_curso_plan', '=', 'c.id_curso_plan')
            ->join('core.curso as cu', 'cu.id_curso', '=', 'cp.id_curso')
            ->leftJoin('seguridad.usuario as u', 'u.id_usuario', '=', 'b.id_usuario')
            ->where('e.codigo_universitario', $codigo)
            ->when($categoria, fn ($q) => $q->where('b.categoria', $categoria))
            ->orderByDesc('b.creada_en')->orderByDesc('b.id_entrada')
            ->get(['b.*', 'cu.nombre as curso', 'e.codigo_universitario as codigo', 'u.correo_institucional as autor']);
    }

    /**
     * @return array{entradas: int, ultima: ?string, pendientes: int}
     */
    public function resumen(Collection $entradas): array
    {
        $manuales = $entradas->where('automatica', false);
        $hoy = now()->toDateString();

        return [
            'entradas' => $manuales->count(),
            'ultima' => $manuales->first()?->creada_en,
            'pendientes' => $entradas->filter(fn ($e) => $e->fecha_seguimiento !== null && $e->fecha_seguimiento >= $hoy)->count(),
        ];
    }

    /**
     * Agrega una entrada. Si define un motivo concreto lo refleja en el caso, y un caso «Sin contacto»
     * pasa a «En seguimiento» porque ya hubo gestión.
     *
     * @param  array{categoria: string, motivo: string, titulo: string, observacion: string, acuerdo?: ?string, fecha_seguimiento?: ?string, fuente?: ?string}  $datos
     */
    public function agregar(int $idCaso, array $datos, int $idUsuario): int
    {
        return DB::transaction(function () use ($idCaso, $datos, $idUsuario) {
            $id = DB::table('gestion_matriculas.bitacora_caso')->insertGetId([
                'id_caso' => $idCaso,
                'categoria' => $datos['categoria'],
                'motivo' => $datos['motivo'],
                'titulo' => $datos['titulo'],
                'observacion' => $datos['observacion'],
                'acuerdo' => $datos['acuerdo'] ?? null,
                'fecha_seguimiento' => $datos['fecha_seguimiento'] ?? null,
                'fuente' => $datos['fuente'] ?? null,
                'automatica' => false,
                'id_usuario' => $idUsuario,
            ], 'id_entrada');

            $caso = DB::table('gestion_matriculas.caso_no_regular')->where('id_caso', $idCaso);
            if ($datos['motivo'] !== 'Sin definir') {
                (clone $caso)->update(['motivo' => $datos['motivo']]);
            }
            (clone $caso)->where('estado', 'Sin contacto')->update(['estado' => 'En seguimiento']);

            return $id;
        });
    }

    public function eliminar(int $idEntrada): ?string
    {
        $codigo = DB::table('gestion_matriculas.bitacora_caso as b')
            ->join('gestion_matriculas.caso_no_regular as c', 'c.id_caso', '=', 'b.id_caso')
            ->join('core.estudiante as e', 'e.id_estudiante', '=', 'c.id_estudiante')
            ->where('b.id_entrada', $idEntrada)->value('e.codigo_universitario');
        DB::table('gestion_matriculas.bitacora_caso')->where('id_entrada', $idEntrada)->delete();

        return $codigo;
    }

    public function existe(int $idEntrada): bool
    {
        return DB::table('gestion_matriculas.bitacora_caso')->where('id_entrada', $idEntrada)->exists();
    }
}
