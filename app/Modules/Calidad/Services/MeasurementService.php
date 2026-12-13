<?php

namespace App\Modules\Calidad\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registra mediciones reutilizando `calidad.medicion_indicador` (una sola fuente por
 * indicador + periodo + cohorte). El resultado lo calcula {@see IndicatorEngine}; el usuario
 * solo aporta numerador, denominador y su sustento.
 */
final class MeasurementService
{
    private const STATE_MAP = [
        IndicatorEngine::CALCULATED => 'sin_validar',
        IndicatorEngine::OBSERVED => 'observado',
        IndicatorEngine::NO_DATA => 'sin_datos',
        IndicatorEngine::NOT_CALCULABLE => 'no_calculable',
        IndicatorEngine::PENDING_DEFINITION => 'pendiente_definicion',
    ];

    public function __construct(
        private readonly IndicatorEngine $engine,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{id_indicador: int, id_periodo: int, cohorte?: ?string, numerador?: float|int|string|null, denominador?: float|int|string|null, observacion?: ?string, id_evidencia_acred?: ?int}  $data
     * @return array{id: int, value: ?float, state: string, message: string, created: bool}
     */
    public function register(array $data, ?int $userId, string $origen = 'manual'): array
    {
        $indicator = DB::table('calidad.indicador')->where('id_indicador', $data['id_indicador'])->first();

        if ($indicator === null) {
            throw ValidationException::withMessages(['id_indicador' => 'El indicador no existe.']);
        }

        if (in_array($indicator->tipo_calculo, ['cualitativo', 'pendiente'], true)) {
            throw ValidationException::withMessages(['numerador' => 'Este indicador no se calcula automáticamente: su ficha técnica oficial o su evaluación cualitativa está pendiente. Registre un informe como evidencia.']);
        }

        $cohort = isset($data['cohorte']) && trim((string) $data['cohorte']) !== '' ? trim((string) $data['cohorte']) : null;

        if ($indicator->usa_cohorte && $cohort === null) {
            throw ValidationException::withMessages(['cohorte' => 'Este indicador se mide por cohorte o promoción: indíquela.']);
        }

        $numerator = $this->number($data['numerador'] ?? null);
        $denominator = $this->number($data['denominador'] ?? null);

        if ($denominator !== null && $denominator <= 0.0 && $indicator->tipo_calculo !== 'conteo'
            && ! ($origen === 'seguimiento_estudiante' && $denominator === 0.0)) {
            throw ValidationException::withMessages(['denominador' => 'El denominador debe ser mayor que 0. Si no hay datos, deje numerador y denominador vacíos.']);
        }

        $result = $this->engine->calculate($indicator->tipo_calculo, $numerator, $denominator);
        $versionId = DB::table('calidad.indicador_version')->where('id_indicador', $indicator->id_indicador)->orderByDesc('version')->value('id_indicador_version');

        return DB::transaction(function () use ($data, $indicator, $cohort, $numerator, $denominator, $result, $versionId, $userId, $origen): array {
            $existing = DB::table('calidad.medicion_indicador')
                ->where('id_indicador', $indicator->id_indicador)
                ->where('id_periodo', $data['id_periodo'])
                ->whereRaw("COALESCE(cohorte, '') = ?", [$cohort ?? ''])
                ->lockForUpdate()
                ->first();

            $payload = [
                'numerador' => $numerator,
                'denominador' => $denominator,
                'valor' => $result['value'],
                'cohorte' => $cohort,
                'id_indicador_version' => $versionId,
                'estado_calidad' => self::STATE_MAP[$result['state']],
                'origen_datos' => $origen,
                'observacion' => $data['observacion'] ?? null,
                'id_evidencia_acred' => $data['id_evidencia_acred'] ?? null,
                'id_user_registro' => $userId,
                'registrado_en' => now(),
            ];

            if ($existing !== null) {
                DB::table('calidad.medicion_indicador')->where('id_medicion', $existing->id_medicion)->update($payload);
                $id = (int) $existing->id_medicion;
                $this->audit->record('medicion_indicador', $id, 'corregir', (array) $existing, $payload, $userId);
            } else {
                $id = (int) DB::table('calidad.medicion_indicador')->insertGetId([
                    ...$payload,
                    'id_indicador' => $indicator->id_indicador,
                    'id_periodo' => $data['id_periodo'],
                ], 'id_medicion');
                $this->audit->record('medicion_indicador', $id, 'crear', null, $payload, $userId);
            }

            return [...$result, 'id' => $id, 'created' => $existing === null];
        });
    }

    public function validate(int $measurementId, string $decision, ?int $userId): void
    {
        $state = match ($decision) {
            'validar' => 'validado',
            'observar' => 'observado',
            default => throw ValidationException::withMessages(['decision' => 'Decisión no válida.']),
        };

        DB::transaction(function () use ($measurementId, $state, $userId): void {
            $row = DB::table('calidad.medicion_indicador')->where('id_medicion', $measurementId)->lockForUpdate()->first();

            if ($row === null) {
                throw ValidationException::withMessages(['id_medicion' => 'La medición no existe.']);
            }

            if ($state === 'validado' && ($row->valor === null || ! in_array($row->estado_calidad, ['sin_validar', 'observado'], true))) {
                throw ValidationException::withMessages(['id_medicion' => 'Solo se valida una medición calculada; los datos faltantes o no calculables no se validan.']);
            }

            DB::table('calidad.medicion_indicador')->where('id_medicion', $measurementId)->update(['estado_calidad' => $state]);
            $this->audit->record('medicion_indicador', $measurementId, $state === 'validado' ? 'validar' : 'observar', ['estado_calidad' => $row->estado_calidad], ['estado_calidad' => $state], $userId);
        });
    }

    private function number(float|int|string|null $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
