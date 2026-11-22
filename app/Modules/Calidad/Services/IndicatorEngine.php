<?php

namespace App\Modules\Calidad\Services;

/**
 * Motor de cálculo de indicadores. Puro (sin BD): recibe tipo de cálculo y variables, devuelve
 * valor y estado del dato. Reglas:
 *  - Datos faltantes ≠ cero: sin numerador/denominador el resultado es `sin_datos`.
 *  - Denominador 0 o negativo ⇒ `no_calculable`, jamás 0 % arbitrario.
 *  - Tipo `pendiente` o `cualitativo` ⇒ `pendiente_definicion`: no se automatiza sin ficha oficial.
 *  - El redondeo es estable (mitad hacia arriba, 2 decimales; 4 en razones simples).
 *  - Comparar con la meta NO es cumplir un requisito: ver {@see self::compareWithTarget()}.
 */
final class IndicatorEngine
{
    public const CALCULATED = 'calculado';

    public const NO_DATA = 'sin_datos';

    public const NOT_CALCULABLE = 'no_calculable';

    public const OBSERVED = 'observado';

    public const PENDING_DEFINITION = 'pendiente_definicion';

    public const TARGET_REACHED = 'meta_alcanzada';

    public const TARGET_AT_RISK = 'en_riesgo';

    public const TARGET_MISSED = 'meta_no_alcanzada';

    public const TARGET_NONE = 'sin_meta';

    public const TARGET_NO_VALUE = 'sin_valor';

    /** @return array{value: ?float, state: string, message: string} */
    public function calculate(string $calculationType, ?float $numerator, ?float $denominator): array
    {
        return match ($calculationType) {
            'razon_porcentual' => $this->ratio($numerator, $denominator, 100.0, 2),
            'razon' => $this->ratio($numerator, $denominator, 1.0, 4),
            'conteo' => $numerator === null
                ? $this->result(null, self::NO_DATA, 'No hay cantidad registrada.')
                : ($numerator < 0
                    ? $this->result(null, self::NOT_CALCULABLE, 'La cantidad no puede ser negativa.')
                    : $this->result($this->round($numerator, 2), self::CALCULATED, 'Conteo registrado.')),
            default => $this->result(null, self::PENDING_DEFINITION, 'El cálculo depende de la ficha técnica oficial o de una evaluación cualitativa; no se automatiza.'),
        };
    }

    /**
     * Compara un resultado con una meta. Devuelve un estado de desempeño frente a la meta; no es
     * cumplimiento de requisito de acreditación.
     *
     * @param  '>='|'<='|'='|null  $operator
     */
    public function compareWithTarget(?float $value, ?float $target, ?string $operator, ?float $minimumThreshold = null): string
    {
        if ($value === null) {
            return self::TARGET_NO_VALUE;
        }

        if ($target === null || $operator === null) {
            return self::TARGET_NONE;
        }

        $reached = match ($operator) {
            '<=' => $value <= $target,
            '=' => abs($value - $target) < 0.00005,
            default => $value >= $target,
        };

        if ($reached) {
            return self::TARGET_REACHED;
        }

        if ($minimumThreshold !== null) {
            $atRisk = $operator === '<=' ? $value <= $minimumThreshold : $value >= $minimumThreshold;

            if ($atRisk) {
                return self::TARGET_AT_RISK;
            }
        }

        return self::TARGET_MISSED;
    }

    /** @return array{value: ?float, state: string, message: string} */
    private function ratio(?float $numerator, ?float $denominator, float $factor, int $decimals): array
    {
        if ($numerator === null || $denominator === null) {
            return $this->result(null, self::NO_DATA, 'Falta el numerador o el denominador.');
        }

        if ($denominator <= 0.0) {
            return $this->result(null, self::NOT_CALCULABLE, 'El denominador debe ser mayor que 0.');
        }

        if ($numerator < 0.0) {
            return $this->result(null, self::NOT_CALCULABLE, 'El numerador no puede ser negativo.');
        }

        $value = $this->round(($numerator * $factor) / $denominator, $decimals);

        if ($factor === 100.0 && $numerator > $denominator) {
            return $this->result($value, self::OBSERVED, 'El numerador supera al denominador: el porcentaje excede 100 %. Verifique las variables.');
        }

        return $this->result($value, self::CALCULATED, 'Calculado a partir de numerador y denominador.');
    }

    private function round(float $value, int $decimals): float
    {
        return round($value, $decimals, PHP_ROUND_HALF_UP);
    }

    /** @return array{value: ?float, state: string, message: string} */
    private function result(?float $value, string $state, string $message): array
    {
        return ['value' => $value, 'state' => $state, 'message' => $message];
    }
}
