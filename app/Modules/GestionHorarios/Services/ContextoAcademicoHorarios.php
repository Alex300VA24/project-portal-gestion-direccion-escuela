<?php

namespace App\Modules\GestionHorarios\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Contexto académico de la escuela única del portal; no acredita usuarios. */
final class ContextoAcademicoHorarios
{
    public static function escuelas(): array
    {
        if (! DB::getSchemaBuilder()->hasTable('core.escuela_profesional')) {
            return [];
        }
        $codigo = trim((string) config('gestion_horarios_integracion.escuela_codigo', ''));
        $consulta = DB::table('core.escuela_profesional');
        if ($codigo !== '') {
            if (! DB::getSchemaBuilder()->hasColumn('core.escuela_profesional', 'codigo')) {
                return [];
            }
            $consulta->where('codigo', $codigo);
        }
        $escuelas = $consulta->get(['id_escuela', 'nombre']);
        $informatica = $escuelas->filter(fn ($e) => str_contains(Str::ascii(mb_strtolower($e->nombre)), 'informatica'));
        $contexto = $informatica->count() === 1 ? $informatica : collect();

        return $contexto->map(fn ($e) => (int) $e->id_escuela)->values()->all();
    }

    public static function planes()
    {
        return DB::table('core.plan_estudios')->whereIn('id_escuela', self::escuelas());
    }

    public static function curso(int $id): object
    {
        $curso = DB::table('core.curso_plan as cp')->join('core.curso as c', 'c.id_curso', '=', 'cp.id_curso')
            ->whereIn('cp.id_plan', self::planes()->select('id_plan'))->where('cp.id_curso_plan', $id)
            ->first(['cp.*', 'c.nombre', 'c.codigo', 'c.horas_teoria', 'c.horas_practica', 'c.horas_laboratorio']);
        abort_unless($curso, 404);

        return $curso;
    }
}
