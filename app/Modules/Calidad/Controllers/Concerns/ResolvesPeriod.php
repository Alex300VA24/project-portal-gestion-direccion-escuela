<?php

namespace App\Modules\Calidad\Controllers\Concerns;

use App\Modules\Calidad\Services\CalidadReadService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Periodo académico elegido por el usuario; persiste en la sesión entre pantallas del módulo. */
trait ResolvesPeriod
{
    /** @return array{periods: Collection<int, object>, period: ?object, periodId: ?int} */
    protected function periodContext(Request $request, CalidadReadService $read): array
    {
        $requested = $request->integer('periodo') ?: ($request->session()->get('calidad.periodo') ?: null);
        $period = $read->period($requested === null ? null : (int) $requested);

        if ($period !== null) {
            $request->session()->put('calidad.periodo', (int) $period->id_periodo);
        }

        return [
            'periods' => $read->periods(),
            'period' => $period,
            'periodId' => $period === null ? null : (int) $period->id_periodo,
        ];
    }
}
