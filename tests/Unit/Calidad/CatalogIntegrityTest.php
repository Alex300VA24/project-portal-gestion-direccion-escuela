<?php

namespace Tests\Unit\Calidad;

use App\Modules\Calidad\Database\Catalog\MatrizCatalog;
use App\Modules\Calidad\Database\Catalog\UntCatalog;
use PHPUnit\Framework\TestCase;

/**
 * El catálogo sembrado debe ser fiel a las fuentes: 29 códigos UNT (no 28), sin metas ni
 * fórmulas inventadas y con todas las correspondencias apuntando a elementos que existen.
 */
final class CatalogIntegrityTest extends TestCase
{
    public function test_unt_has_the_29_original_indicator_codes_without_duplicates(): void
    {
        $codes = array_column(UntCatalog::indicadores(), 'codigo');

        $this->assertCount(29, $codes);
        $this->assertCount(29, array_unique($codes));
        $this->assertSame(UntCatalog::TOTAL_INDICADORES, count($codes));
    }

    public function test_unt_codes_match_the_matrix_sheet_one_to_one(): void
    {
        $fromCompendium = array_column(UntCatalog::indicadores(), 'codigo');
        $fromMatrix = array_column(MatrizCatalog::data()['indicadores_unt'], 'Código institucional');

        sort($fromCompendium);
        sort($fromMatrix);

        $this->assertSame($fromMatrix, $fromCompendium);
    }

    public function test_every_indicator_belongs_to_a_known_process(): void
    {
        $processes = array_column(UntCatalog::procesos(), 'codigo');

        foreach (UntCatalog::indicadores() as $indicator) {
            $this->assertContains($indicator['proceso'], $processes, "{$indicator['codigo']} apunta a un proceso inexistente");
        }
    }

    public function test_only_the_four_visible_targets_are_loaded(): void
    {
        $targets = [];

        foreach (UntCatalog::indicadores() as $indicator) {
            if ($indicator['meta'] !== null) {
                $targets[$indicator['codigo']] = $indicator['meta'];
            }
        }

        $this->assertSame([
            'I-M01.01-DPA-004' => 80.0,
            'M01.01.04.01-FI-001' => 70.0,
            'M01.01.04.02-FI-001' => 65.0,
            'M01.01.04.02-FI-002' => 80.0,
        ], $targets);
    }

    public function test_no_official_formula_is_invented(): void
    {
        foreach (UntCatalog::indicadores() as $indicator) {
            $this->assertStringEndsWith('...', $indicator['formula_parcial'], "{$indicator['codigo']}: se conserva el texto cortado tal como figura, sin completarlo");
        }
    }

    public function test_extra_indicators_are_the_twelve_proposals(): void
    {
        $codes = array_column(MatrizCatalog::extras(), 'codigo');

        $this->assertSame(array_map(fn (int $n): string => sprintf('EXT-%02d', $n), range(1, 12)), $codes);

        foreach (MatrizCatalog::extras() as $extra) {
            $this->assertNotNull($extra['numerador']);
            $this->assertNotNull($extra['denominador']);
        }
    }

    public function test_framework_catalogs_have_the_documented_sizes(): void
    {
        $icacit = MatrizCatalog::icacitRequisitos();
        $sineace = MatrizCatalog::sineaceRequisitos();

        $this->assertCount(9, array_filter($icacit, fn (array $r): bool => $r['tipo'] === 'criterio'));
        $this->assertCount(11, array_filter($icacit, fn (array $r): bool => $r['tipo'] === 'atributo'));
        $this->assertCount(10, $sineace);
        $this->assertCount(0, array_filter($sineace, fn (array $r): bool => $r['tipo'] !== 'estandar'), 'no se inventan criterios SINEACE');
    }

    public function test_requirement_codes_are_unique_inside_each_framework(): void
    {
        foreach ([MatrizCatalog::icacitRequisitos(), MatrizCatalog::sineaceRequisitos()] as $requirements) {
            $codes = array_column($requirements, 'codigo');
            $this->assertSame($codes, array_unique($codes));
        }
    }

    public function test_every_correspondence_points_to_existing_items(): void
    {
        $indicators = array_merge(array_column(UntCatalog::indicadores(), 'codigo'), array_column(MatrizCatalog::extras(), 'codigo'));
        $requirements = [
            'ICACIT' => array_column(MatrizCatalog::icacitRequisitos(), 'codigo'),
            'SINEACE' => array_column(MatrizCatalog::sineaceRequisitos(), 'codigo'),
        ];

        $links = MatrizCatalog::correspondencias();
        $this->assertNotEmpty($links);

        foreach ($links as $link) {
            $this->assertContains($link['indicador'], $indicators, "indicador desconocido {$link['indicador']}");
            $this->assertContains($link['requisito'], $requirements[$link['marco']], "{$link['marco']} desconoce {$link['requisito']}");
            $this->assertNotEmpty($link['fuentes']);
        }
    }

    public function test_pending_validations_name_the_missing_document(): void
    {
        $pendings = MatrizCatalog::pendientes();
        $codes = array_column($pendings, 'codigo');

        $this->assertContains('CRIT-SIN-2026', $codes);
        $this->assertContains('IND-SIN-2026', $codes);
        $this->assertContains('DISC-ICACIT', $codes);

        foreach ($pendings as $pending) {
            $this->assertNotSame('Documento oficial por identificar.', $pending['documento'], "{$pending['codigo']} sin documento requerido");
        }
    }

    public function test_every_document_belongs_to_a_known_process_or_none(): void
    {
        $processes = array_column(UntCatalog::procesos(), 'codigo');
        $codes = [];

        foreach (UntCatalog::documentos() as $document) {
            $codes[] = $document['codigo'];
            $this->assertTrue($document['proceso'] === null || in_array($document['proceso'], $processes, true));
        }

        $this->assertSame($codes, array_unique($codes), 'códigos de documento duplicados');
    }
}
