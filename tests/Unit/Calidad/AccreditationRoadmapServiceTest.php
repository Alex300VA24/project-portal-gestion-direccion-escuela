<?php

namespace Tests\Unit\Calidad;

use App\Modules\Calidad\Services\AccreditationRoadmapService;
use PHPUnit\Framework\TestCase;

final class AccreditationRoadmapServiceTest extends TestCase
{
    public function test_each_framework_has_five_ordered_steps_with_documents(): void
    {
        $service = new AccreditationRoadmapService;

        foreach (['UNT', 'ICACIT', 'SINEACE'] as $framework) {
            $steps = $service->steps($framework);

            $this->assertCount(5, $steps);
            foreach ($steps as $step) {
                $this->assertNotSame('', $step['title']);
                $this->assertNotSame('', $step['action']);
                $this->assertNotSame('', $step['output']);
                $this->assertNotEmpty($step['documents']);
            }
        }
    }

    public function test_sources_keep_official_and_preliminary_material_separate(): void
    {
        $service = new AccreditationRoadmapService;

        $this->assertSame('Pendiente de anexar', $service->sources('UNT')[0]['status']);
        $this->assertSame('Oficial consultada', $service->sources('ICACIT')[0]['status']);
        $this->assertSame('Oficial consultada', $service->sources('SINEACE')[0]['status']);

        foreach (['UNT', 'ICACIT', 'SINEACE'] as $framework) {
            $this->assertContains('Preliminar', array_column($service->sources($framework), 'status'));
            $this->assertContains('Auxiliar', array_column($service->sources($framework), 'status'));
        }
    }
}
