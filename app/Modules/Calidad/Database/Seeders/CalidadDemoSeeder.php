<?php

namespace App\Modules\Calidad\Database\Seeders;

use App\Modules\Calidad\Services\IndicatorEngine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Datos sintéticos para revisar la interfaz de Calidad en desarrollo.
 *
 * No valida fórmulas, no evalúa requisitos y no declara cumplimiento. Las mediciones se
 * identifican como DEMO y nacen sin validar. El generador usa una semilla fija para que los
 * gráficos sean variados, reproducibles e idempotentes.
 */
final class CalidadDemoSeeder extends Seeder
{
    private const ORIGIN = 'demo_sintetico';

    public function run(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('calidad.medicion_indicador')) {
            throw new RuntimeException('CalidadDemoSeeder requiere PostgreSQL y las migraciones del módulo Calidad.');
        }

        $periods = DB::table('core.periodo_academico')
            ->whereIn('codigo', ['2026-I', '2026-II'])
            ->orderBy('fecha_inicio')
            ->get(['id_periodo', 'codigo', 'fecha_inicio', 'fecha_fin']);
        $userId = DB::table('public.users')->where('email', 'director@portal.local')->value('id');

        if ($periods->count() < 2 || $userId === null) {
            throw new RuntimeException('Ejecute primero PortalBaseSeeder: faltan los periodos 2026-I/2026-II o la cuenta director@portal.local.');
        }

        mt_srand(20261126);

        DB::transaction(function () use ($periods, $userId): void {
            $measurements = $this->seedMeasurements($periods, (int) $userId);
            $evidences = $this->seedEvidences($periods, (int) $userId);
            $plans = $this->seedImprovementPlans($periods, (int) $userId);

            $this->command?->info("Calidad DEMO: {$measurements} mediciones sintéticas, {$evidences} evidencias y {$plans} planes. No se crearon evaluaciones de cumplimiento.");
        });
    }

    private function seedMeasurements($periods, int $userId): int
    {
        $indicators = DB::table('calidad.indicador as i')
            ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')
            ->leftJoin('calidad.indicador_version as v', function ($join): void {
                $join->on('v.id_indicador', '=', 'i.id_indicador')->where('v.version', 1);
            })
            ->whereIn('m.clave', ['UNT', 'EXTRA'])
            ->whereIn('i.tipo_calculo', ['razon_porcentual', 'razon', 'conteo'])
            ->orderBy('m.clave')->orderBy('i.codigo')
            ->get(['i.id_indicador', 'i.codigo', 'i.tipo_calculo', 'i.usa_cohorte', 'v.id_indicador_version']);

        $engine = app(IndicatorEngine::class);
        $inserted = 0;

        foreach ($periods as $periodIndex => $period) {
            foreach ($indicators as $indicatorIndex => $indicator) {
                $cohort = $indicator->usa_cohorte ? sprintf('202%d-I', 2 + ($indicatorIndex % 4)) : null;
                $exists = DB::table('calidad.medicion_indicador')
                    ->where('id_indicador', $indicator->id_indicador)
                    ->where('id_periodo', $period->id_periodo)
                    ->where(function ($query) use ($cohort): void {
                        $cohort === null ? $query->whereNull('cohorte') : $query->where('cohorte', $cohort);
                    })->exists();

                if ($exists) {
                    continue;
                }

                [$numerator, $denominator] = $this->variables($indicator->tipo_calculo, $periodIndex);
                $result = $engine->calculate($indicator->tipo_calculo, $numerator, $denominator);

                DB::table('calidad.medicion_indicador')->insert([
                    'id_indicador' => $indicator->id_indicador,
                    'id_periodo' => $period->id_periodo,
                    'cohorte' => $cohort,
                    'numerador' => $numerator,
                    'denominador' => $denominator,
                    'valor' => $result['value'],
                    'id_indicador_version' => $indicator->id_indicador_version,
                    'estado_calidad' => 'sin_validar',
                    'origen_datos' => self::ORIGIN,
                    'observacion' => 'DEMO: valor sintético aleatorio para revisar gráficos. No es dato oficial ni acredita cumplimiento.',
                    'id_user_registro' => $userId,
                    'registrado_en' => now()->subDays(28 - ($periodIndex * 17) + ($indicatorIndex % 9)),
                ]);
                $inserted++;
            }
        }

        return $inserted;
    }

    /** @return array{0: float, 1: ?float} */
    private function variables(string $type, int $periodIndex): array
    {
        if ($type === 'conteo') {
            return [(float) mt_rand(28, 145), null];
        }

        $denominator = (float) mt_rand(70, 190);
        $factor = mt_rand(58 + ($periodIndex * 4), 94) / 100;

        return [round($denominator * $factor, 2), $denominator];
    }

    private function seedEvidences($periods, int $userId): int
    {
        $active = $periods->last();
        $rows = [
            ['Acta del comité de calidad', 'validada', false],
            ['Informe de seguimiento de indicadores', 'pendiente', false],
            ['Matriz de revisión curricular', 'validada', false],
            ['Reporte de consulta a grupos de interés', 'pendiente', false],
            ['Inventario de laboratorios', 'validada', true],
            ['Plan de mejora del programa', 'pendiente', false],
        ];
        $inserted = 0;

        foreach ($rows as $index => [$title, $state, $expired]) {
            $demoTitle = '[DEMO] '.$title;
            if (DB::table('calidad.evidencia_acreditacion')->where('titulo', $demoTitle)->exists()) {
                continue;
            }

            DB::table('calidad.evidencia_acreditacion')->insert([
                'titulo' => $demoTitle,
                'descripcion' => 'Documento sintético para previsualizar estados y gráficos del repositorio.',
                'tipo_fuente' => 'url',
                'url_externa' => "https://example.com/calidad/demo/evidencia-{$index}",
                'fuente' => 'DEMO sintético',
                'vigente_desde' => $active->fecha_inicio,
                'vigente_hasta' => $expired ? Carbon::parse($active->fecha_inicio)->addWeeks(6)->toDateString() : $active->fecha_fin,
                'id_periodo' => $active->id_periodo,
                'id_responsable' => $userId,
                'estado_validacion' => $state,
                'validado_por' => $state === 'validada' ? $userId : null,
                'validado_en' => $state === 'validada' ? now()->subDays(5 + $index) : null,
                'permiso_acceso' => 'institucional',
                'creado_en' => now()->subDays(14 - $index),
            ]);
            $inserted++;
        }

        return $inserted;
    }

    private function seedImprovementPlans($periods, int $userId): int
    {
        $period = $periods->last();
        $indicators = DB::table('calidad.indicador as i')
            ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')
            ->where('m.clave', 'UNT')->orderBy('i.codigo')->limit(3)->pluck('i.id_indicador')->values();
        $rows = [
            ['[DEMO] Reforzar trazabilidad de mediciones', 'En curso', 64],
            ['[DEMO] Completar responsables de evidencia', 'En Progreso', 38],
            ['[DEMO] Revisar fichas técnicas pendientes', 'Planificado', 12],
        ];
        $inserted = 0;

        foreach ($rows as $index => [$title, $state, $progress]) {
            $plan = DB::table('calidad.plan_mejora')->where('titulo', $title)->first();
            if ($plan === null) {
                $planId = DB::table('calidad.plan_mejora')->insertGetId([
                    'id_indicador' => $indicators[$index] ?? $indicators->first(),
                    'id_periodo' => $period->id_periodo,
                    'titulo' => $title,
                    'descripcion' => 'Plan sintético para revisar la interfaz. No representa una decisión oficial del comité.',
                    'id_user_responsable' => $userId,
                    'hallazgo' => 'DEMO: brecha ficticia sin efecto en la evaluación de requisitos.',
                    'fecha_inicio' => now()->subDays(35 - ($index * 7))->toDateString(),
                    'fecha_fin' => now()->addDays(45 + ($index * 15))->toDateString(),
                    'estado' => $state,
                ], 'id_plan_mejora');
                $inserted++;
            } else {
                $planId = $plan->id_plan_mejora;
            }

            DB::table('calidad.accion_mejora')->updateOrInsert(
                ['id_plan_mejora' => $planId, 'descripcion' => 'DEMO: acción de seguimiento '.$index],
                [
                    'id_user_responsable' => $userId,
                    'fecha_limite' => now()->addDays(20 + ($index * 12))->toDateString(),
                    'avance_porcentaje' => $progress,
                    'estado' => $progress >= 100 ? 'Completada' : 'En curso',
                ],
            );
        }

        return $inserted;
    }
}
