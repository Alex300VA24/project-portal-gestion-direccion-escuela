<?php

namespace App\Modules\GestionMatriculas\Support;

use Illuminate\Support\Facades\DB;

final class Periodos
{
    /** @return list<object{id_periodo: int, codigo: string, estado: string}> */
    public static function todos(): array
    {
        return DB::table('core.periodo_academico')->orderByDesc('fecha_inicio')->get(['id_periodo', 'codigo', 'estado'])->all();
    }

    /** El período activo; si no hay, el más reciente que ya empezó. */
    public static function actual(): ?int
    {
        $activo = DB::table('core.periodo_academico')->whereRaw("upper(estado) in ('ACTIVO', 'EN_CURSO')")->orderByDesc('fecha_inicio')->value('id_periodo');
        $id = $activo ?: DB::table('core.periodo_academico')->orderByDesc('fecha_inicio')->value('id_periodo');

        return $id ? (int) $id : null;
    }

    public static function codigo(?int $id): ?string
    {
        return $id ? DB::table('core.periodo_academico')->where('id_periodo', $id)->value('codigo') : null;
    }
}
