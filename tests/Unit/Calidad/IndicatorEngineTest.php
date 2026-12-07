<?php

namespace Tests\Unit\Calidad;

use App\Modules\Calidad\Services\IndicatorEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IndicatorEngineTest extends TestCase
{
    private IndicatorEngine $engine;

    protected function setUp(): void
    {
        $this->engine = new IndicatorEngine;
    }

    public function test_percentage_ratio_is_calculated_with_stable_rounding(): void
    {
        $result = $this->engine->calculate('razon_porcentual', 2, 3);

        $this->assertSame(66.67, $result['value']);
        $this->assertSame(IndicatorEngine::CALCULATED, $result['state']);
        $this->assertSame(12.5, $this->engine->calculate('razon_porcentual', 1, 8)['value']);
        $this->assertSame(0.13, $this->engine->calculate('razon_porcentual', 1, 800)['value']);
    }

    public function test_zero_numerator_is_a_real_zero_not_missing_data(): void
    {
        $result = $this->engine->calculate('razon_porcentual', 0, 40);

        $this->assertSame(0.0, $result['value']);
        $this->assertSame(IndicatorEngine::CALCULATED, $result['state']);
    }

    #[DataProvider('missingData')]
    public function test_missing_variables_are_no_data_never_zero(?float $numerator, ?float $denominator): void
    {
        $result = $this->engine->calculate('razon_porcentual', $numerator, $denominator);

        $this->assertNull($result['value']);
        $this->assertSame(IndicatorEngine::NO_DATA, $result['state']);
    }

    /** @return array<string, array{?float, ?float}> */
    public static function missingData(): array
    {
        return ['sin numerador' => [null, 10.0], 'sin denominador' => [5.0, null], 'sin ambos' => [null, null]];
    }

    #[DataProvider('invalidDenominators')]
    public function test_non_positive_denominator_is_not_calculable(float $denominator): void
    {
        $result = $this->engine->calculate('razon_porcentual', 5, $denominator);

        $this->assertNull($result['value']);
        $this->assertSame(IndicatorEngine::NOT_CALCULABLE, $result['state']);
    }

    /** @return array<string, array{float}> */
    public static function invalidDenominators(): array
    {
        return ['cero' => [0.0], 'negativo' => [-4.0]];
    }

    public function test_numerator_above_denominator_is_flagged_for_review(): void
    {
        $result = $this->engine->calculate('razon_porcentual', 12, 10);

        $this->assertSame(120.0, $result['value']);
        $this->assertSame(IndicatorEngine::OBSERVED, $result['state']);
    }

    public function test_simple_ratio_keeps_four_decimals(): void
    {
        $this->assertSame(0.6667, $this->engine->calculate('razon', 2, 3)['value']);
    }

    public function test_count_uses_only_the_numerator(): void
    {
        $this->assertSame(7.0, $this->engine->calculate('conteo', 7, null)['value']);
        $this->assertSame(IndicatorEngine::NO_DATA, $this->engine->calculate('conteo', null, null)['state']);
        $this->assertSame(IndicatorEngine::NOT_CALCULABLE, $this->engine->calculate('conteo', -1, null)['state']);
    }

    #[DataProvider('unautomatedTypes')]
    public function test_pending_or_qualitative_types_are_never_automated(string $type): void
    {
        $result = $this->engine->calculate($type, 10, 20);

        $this->assertNull($result['value']);
        $this->assertSame(IndicatorEngine::PENDING_DEFINITION, $result['state']);
    }

    /** @return array<string, array{string}> */
    public static function unautomatedTypes(): array
    {
        return ['pendiente' => ['pendiente'], 'cualitativo' => ['cualitativo'], 'desconocido' => ['otro']];
    }

    public function test_target_comparison_is_performance_not_compliance(): void
    {
        $this->assertSame(IndicatorEngine::TARGET_NO_VALUE, $this->engine->compareWithTarget(null, 80, '>='));
        $this->assertSame(IndicatorEngine::TARGET_NONE, $this->engine->compareWithTarget(75, null, null));
        $this->assertSame(IndicatorEngine::TARGET_REACHED, $this->engine->compareWithTarget(80, 80, '>='));
        $this->assertSame(IndicatorEngine::TARGET_MISSED, $this->engine->compareWithTarget(79.9, 80, '>='));
        $this->assertSame(IndicatorEngine::TARGET_AT_RISK, $this->engine->compareWithTarget(75, 80, '>=', 70));
        $this->assertSame(IndicatorEngine::TARGET_REACHED, $this->engine->compareWithTarget(5, 10, '<='));
        $this->assertSame(IndicatorEngine::TARGET_MISSED, $this->engine->compareWithTarget(11, 10, '<='));
    }
}
