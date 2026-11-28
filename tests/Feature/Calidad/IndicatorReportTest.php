<?php

namespace Tests\Feature\Calidad;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class IndicatorReportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('calidad.marco_calidad')) {
            $this->markTestSkipped('Requiere migrar el módulo Calidad.');
        }
    }

    public function test_report_is_available_in_each_framework_and_restricted_to_institutional_staff(): void
    {
        $this->get(route('calidad.indicators.reports.builder'))->assertRedirect(route('login'));

        $student = $this->user('alumno');
        $this->actingAs($student)->get(route('calidad.indicators.reports.builder'))->assertForbidden();
        $this->post(route('calidad.indicators.reports.pdf'))->assertForbidden();
        $this->get(route('calidad.indicators.framework', ['marco' => 'unt']))->assertOk()->assertDontSee('Construir informe');

        $period = $this->period(2098);
        $this->actingAs($this->user('secretaria'));
        foreach (['unt', 'icacit', 'sineace'] as $framework) {
            $params = ['marco' => $framework, 'periodo' => $period];
            $this->get(route('calidad.indicators.framework', $params))->assertOk()->assertSee('Construir informe');
            $report = $this->get(route('calidad.indicators.reports.builder', $params))
                ->assertOk()->assertSee('Constructor de informes')->assertSee('Descargar PDF');
            if ($framework === 'sineace') {
                $report->assertSee('Catálogo parcial')->assertDontSee('Indicadores oficiales verificados');
            }
        }
    }

    public function test_chosen_periods_keep_cohorts_and_exclude_demonstration_data_from_preview_and_pdf(): void
    {
        $past = $this->period(2097);
        $cutoff = $this->period(2098);
        $indicator = DB::table('calidad.indicador')->where('codigo', 'M01.04/PG-I4')->value('id_indicador');
        foreach ([[$past, '2095-I', 0, 'manual'], [$cutoff, '2096-I', 65.5, 'manual'], [$cutoff, '2096-II', 82, 'manual'], [$cutoff, '2094-I', 99.5, 'demo_sintetico']] as [$period, $cohort, $value, $origin]) {
            DB::table('calidad.medicion_indicador')->insert([
                'id_indicador' => $indicator, 'id_periodo' => $period, 'cohorte' => $cohort, 'valor' => $value,
                'estado_calidad' => 'validado', 'origen_datos' => $origin,
            ]);
        }
        $payload = [
            'marco' => 'unt', 'modo' => 'comparar', 'periodos' => [$cutoff, $past],
            'indicadores' => [$indicator], 'secciones' => ['resumen', 'resultados', 'tendencia', 'firmas'],
            'titulo' => 'Informe de resultados 2098', 'elaborado_por' => 'Equipo de Calidad',
        ];

        $this->actingAs($this->user('director_escuela'));
        $preview = $this->post(route('calidad.indicators.reports.preview'), $payload)
            ->assertOk()->assertSee('Informe de resultados 2098')->assertSee('2096-I')->assertSee('2096-II')
            ->assertSee('65,5')->assertDontSee('99,5')->assertDontSee('2094-I')->assertDontSee('Fichas técnicas</h2>', false);
        $this->assertSame('2098-I', $preview->viewData('period')->codigo);
        $this->assertSame([0.0], $preview->viewData('indicators')->first()['history']->get($past)->pluck('valor')->map(fn ($value) => (float) $value)->all());

        $pdf = $this->post(route('calidad.indicators.reports.pdf'), $payload)
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="informe-indicadores-unt-2098-i.pdf"');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_rejects_periods_and_indicators_outside_the_report_scope(): void
    {
        $period = $this->period(2098);
        $proposed = DB::table('calidad.indicador')->where('codigo', 'EXT-01')->value('id_indicador');
        $payload = [
            'marco' => 'unt', 'modo' => 'reciente', 'periodo' => $period, 'historial' => 4,
            'indicadores' => [$proposed], 'secciones' => ['resumen'],
        ];

        $this->actingAs($this->user('director_escuela'));
        $this->post(route('calidad.indicators.reports.preview'), $payload)->assertSessionHasErrors('indicadores');
        $this->post(route('calidad.indicators.reports.pdf'), [...$payload, 'periodo' => -1])->assertSessionHasErrors('periodo');
    }

    public function test_accreditation_reports_keep_indicator_origin_and_human_evaluation(): void
    {
        $period = $this->period(2098);
        $this->actingAs($this->user('comite_calidad'));

        foreach (['icacit', 'sineace'] as $framework) {
            $builder = $this->get(route('calidad.indicators.reports.builder', ['marco' => $framework, 'periodo' => $period]))->assertOk();
            $indicator = $builder->viewData('catalog')->firstWhere('origin', 'UNT');
            $this->assertNotNull($indicator);

            $payload = [
                'marco' => $framework, 'modo' => 'reciente', 'periodo' => $period, 'historial' => 1,
                'indicadores' => [$indicator['id']], 'secciones' => ['resultados', 'alineamiento', 'brechas'],
            ];

            $preview = $this->post(route('calidad.indicators.reports.preview'), $payload)
                ->assertOk()->assertSee('Pendiente de revisión')->assertSee('Sin evaluar')->assertSee('Catálogo parcial');
            $this->assertSame('UNT', $preview->viewData('indicators')->sole()['origin']);

            $this->post(route('calidad.indicators.reports.pdf'), $payload)
                ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="informe-indicadores-'.$framework.'-2098-i.pdf"');
        }
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function period(int $year): int
    {
        return DB::table('core.periodo_academico')->insertGetId([
            'codigo' => $year.'-I', 'anio' => $year, 'tipo' => 'REGULAR', 'estado' => 'Activo',
            'fecha_inicio' => $year.'-03-01', 'fecha_fin' => $year.'-07-31', 'numero_semanas' => 16,
        ], 'id_periodo');
    }
}
