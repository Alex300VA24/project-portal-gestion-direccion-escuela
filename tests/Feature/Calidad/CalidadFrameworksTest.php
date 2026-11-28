<?php

namespace Tests\Feature\Calidad;

use App\Models\User;
use App\Modules\Calidad\Database\Catalog\UntCatalog;
use App\Modules\Calidad\Database\Seeders\CalidadDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Requiere PostgreSQL con `module:migrate calidad` aplicado (catálogos sembrados). En SQLite se omite.
 * Cada prueba corre dentro de una transacción que se revierte.
 */
final class CalidadFrameworksTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('calidad.marco_calidad') || DB::table('calidad.marco_calidad')->count() < 4) {
            $this->markTestSkipped('Requiere PostgreSQL con el módulo Calidad migrado y sembrado.');
        }

        // Roles y permisos del módulo (idempotente, dentro de la transacción de la prueba).
        $this->seed(\App\Modules\Calidad\Database\Seeders\CalidadPermissionSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_catalogs_are_seeded_from_the_sources(): void
    {
        $this->assertSame(29, $this->indicatorCount('UNT'));
        $this->assertSame(12, $this->indicatorCount('EXTRA'));
        $this->assertSame(0, $this->indicatorCount('SINEACE'), 'no se inventan indicadores oficiales SINEACE');
        $this->assertSame(0, DB::table('calidad.indicador')->whereNull('id_marco_origen')->count());
        $this->assertSame(10, $this->requirementCount('SINEACE', 'estandar'));
        $this->assertSame(0, $this->requirementCount('SINEACE', 'criterio'));
        $this->assertSame(9, $this->requirementCount('ICACIT', 'criterio'));
        $this->assertSame(11, $this->requirementCount('ICACIT', 'atributo'));

        $this->assertSame(0, DB::table('calidad.indicador_version')->whereNotNull('formula_texto')->count(), 'ninguna fórmula oficial está completa');
        $this->assertSame(0, DB::table('calidad.medicion_indicador')->count());
        $this->assertSame(
            0,
            DB::table('calidad.requisito_indicador')->where('estado_revision', '<>', 'pendiente')->count(),
            'las correspondencias de la matriz nacen pendientes de revisión humana',
        );
    }

    public function test_demo_seeder_is_idempotent_labeled_and_never_evaluates_requirements(): void
    {
        User::firstOrCreate(
            ['email' => 'director@portal.local'],
            ['name' => 'Director Demo', 'password' => bcrypt('Portal2026!'), 'email_verified_at' => now()],
        );
        foreach ([
            ['codigo' => '2026-I', 'anio' => 2026, 'tipo' => 'I', 'fecha_inicio' => '2026-04-13', 'fecha_fin' => '2026-08-08', 'estado' => 'Cerrado'],
            ['codigo' => '2026-II', 'anio' => 2026, 'tipo' => 'II', 'fecha_inicio' => '2026-08-24', 'fecha_fin' => '2026-12-19', 'estado' => 'Activo'],
        ] as $period) {
            DB::table('core.periodo_academico')->updateOrInsert(['codigo' => $period['codigo']], [...$period, 'numero_semanas' => 17]);
        }

        $evaluationsBefore = DB::table('calidad.evaluacion_requisito')->count();
        $this->seed(CalidadDemoSeeder::class);

        $demoMeasurements = DB::table('calidad.medicion_indicador')->where('origen_datos', 'demo_sintetico');
        $this->assertGreaterThan(0, $demoMeasurements->count());
        $this->assertSame(0, (clone $demoMeasurements)->where('estado_calidad', '<>', 'sin_validar')->count());
        $this->assertSame(0, (clone $demoMeasurements)->where('observacion', 'not like', 'DEMO:%')->count());
        $this->assertGreaterThan(0, DB::table('calidad.evidencia_acreditacion')->where('titulo', 'like', '[DEMO]%')->count());
        $this->assertGreaterThan(0, DB::table('calidad.plan_mejora')->where('titulo', 'like', '[DEMO]%')->count());
        $this->assertSame($evaluationsBefore, DB::table('calidad.evaluacion_requisito')->count());

        $counts = [
            $demoMeasurements->count(),
            DB::table('calidad.evidencia_acreditacion')->where('titulo', 'like', '[DEMO]%')->count(),
            DB::table('calidad.plan_mejora')->where('titulo', 'like', '[DEMO]%')->count(),
        ];
        $this->seed(CalidadDemoSeeder::class);
        $this->assertSame($counts, [
            DB::table('calidad.medicion_indicador')->where('origen_datos', 'demo_sintetico')->count(),
            DB::table('calidad.evidencia_acreditacion')->where('titulo', 'like', '[DEMO]%')->count(),
            DB::table('calidad.plan_mejora')->where('titulo', 'like', '[DEMO]%')->count(),
        ]);
    }

    public function test_every_framework_has_its_own_map_and_indicator_page(): void
    {
        $user = $this->userWithRole('director_escuela');

        $maps = ['unt' => 'Mapa institucional', 'icacit' => 'Mapa de alineamiento', 'sineace' => 'Faltan criterios, evidencias e indicadores oficiales 2026'];

        foreach ($maps as $slug => $text) {
            $response = $this->actingAs($user)->get("/calidad/mapa-procesos/{$slug}")
                ->assertOk()
                ->assertSee('Mapa de procesos')
                ->assertSee($text)
                ->assertSee('Pasos y documentos para preparar el marco')
                ->assertSee('Fuentes usadas y alcance');

            if ($slug === 'unt') {
                $response->assertSee('Pendiente de anexar')->assertSee('Documentos del proceso');
            } else {
                $response->assertSee('Oficial consultada')->assertSee('Documentos o evidencias');
            }
        }

        foreach (['unt', 'icacit', 'sineace', 'extras'] as $slug) {
            $this->actingAs($user)->get("/calidad/indicadores/{$slug}")->assertOk()->assertSee('Calidad UNT')->assertSee('ICACIT')->assertSee('SINEACE')->assertSee('Extras propuestos');
        }

        $this->actingAs($user)->get('/calidad/mapa-procesos/otro')->assertNotFound();
        $this->actingAs($user)->get('/calidad/indicadores/otro')->assertNotFound();
        $this->actingAs($user)->get('/calidad/mapa-procesos/correspondencias')->assertOk()->assertSee('Correspondencias preliminares');
    }

    public function test_legacy_routes_redirect_to_calidad_unt(): void
    {
        $user = $this->userWithRole('alumno');

        $this->actingAs($user)->get('/calidad/mapa-procesos')->assertRedirect(route('calidad.process-map.show', ['marco' => 'unt']));
        $this->actingAs($user)->get('/calidad/indicadores')->assertRedirect(route('calidad.indicators.framework', ['marco' => 'unt']));
    }

    public function test_unt_tab_lists_the_29_original_codes_and_keeps_formulas_pending(): void
    {
        $this->actingAs($this->userWithRole('director_escuela'));
        $codes = collect();
        foreach ([1 => 12, 2 => 12, 3 => 5] as $page => $expectedCount) {
            $response = $this->get("/calidad/indicadores/unt?dato=sin_dato&page={$page}")->assertOk()
                ->assertSee("Página {$page} de 3 · 29 registros")
                ->assertSee('Indicadores: Sin medición 29')
                ->assertSee('Fórmulas y metas pendientes de la ficha oficial')
                ->assertSee('Pendiente de validación');
            $items = $response->viewData('indicatorPage')->getCollection();
            $this->assertCount($expectedCount, $items);
            $this->assertSame($expectedCount, substr_count($response->getContent(), '<article class="q-card">'));
            $codes = $codes->concat($items->pluck('code'));
        }

        $this->assertEqualsCanonicalizing(array_column(UntCatalog::indicadores(), 'codigo'), $codes->all());
    }

    public function test_sineace_tab_does_not_fabricate_official_indicators(): void
    {
        $this->actingAs($this->userWithRole('director_escuela'))->get('/calidad/indicadores/sineace')
            ->assertOk()
            ->assertSee('Pendiente de verificación: 0 de 29 fichas oficiales cargadas')
            ->assertSee('Catálogo parcial');
    }

    public function test_icacit_tab_separates_requirements_from_proposed_indicators(): void
    {
        $this->actingAs($this->userWithRole('director_escuela'))->get('/calidad/indicadores/icacit')
            ->assertOk()
            ->assertSee('Propuesto para ICACIT')
            ->assertSee('Origen: UNT')
            ->assertSee('AG-I01');
    }

    public function test_dashboard_explains_scope_and_never_claims_accreditation(): void
    {
        $this->actingAs($this->userWithRole('director_escuela'))->get('/calidad/home')
            ->assertOk()
            ->assertSee('Calidad y Acreditación')
            ->assertSee('El avance documental no es acreditación')
            ->assertSee('Aún no hay mediciones')
            ->assertSee('0 de 29')
            ->assertDontSee('Acreditación lograda');
    }

    public function test_measurement_is_calculated_by_the_engine_and_corrected_without_duplicates(): void
    {
        $user = $this->userWithRole('secretaria');
        $period = $this->period();
        $indicator = $this->indicatorId('UNT', 'I-M01.01-DPA-004');

        $this->actingAs($user)->post("/calidad/indicadores/detalle/{$indicator}/mediciones", ['id_periodo' => $period, 'numerador' => 40, 'denominador' => 50])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, DB::table('calidad.medicion_indicador')->where('id_indicador', $indicator)->count());
        $row = DB::table('calidad.medicion_indicador')->where('id_indicador', $indicator)->first();
        $this->assertSame(80.0, (float) $row->valor);
        $this->assertSame('sin_validar', $row->estado_calidad);
        $this->assertNotNull($row->id_indicador_version);

        $this->actingAs($user)->post("/calidad/indicadores/detalle/{$indicator}/mediciones", ['id_periodo' => $period, 'numerador' => 45, 'denominador' => 50])->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('calidad.medicion_indicador')->where('id_indicador', $indicator)->count(), 'no hay doble medición por periodo');
        $this->assertSame(90.0, (float) DB::table('calidad.medicion_indicador')->where('id_indicador', $indicator)->value('valor'));
        $this->assertSame(['crear', 'corregir'], DB::table('calidad.auditoria_cambio')->where('entidad', 'medicion_indicador')->orderBy('id_auditoria')->pluck('accion')->all());

        $this->actingAs($user)->get("/calidad/indicadores/unt?periodo={$period}")->assertOk()->assertSee('90.00')->assertSee('Meta alcanzada')->assertSee('Dato sin validar');
    }

    public function test_measurement_rejects_zero_denominator_and_missing_cohort(): void
    {
        $user = $this->userWithRole('secretaria');
        $period = $this->period();
        $plain = $this->indicatorId('UNT', 'I-M01.01-DPA-004');
        $byCohort = $this->indicatorId('UNT', 'M01.04/PG-I4');

        $this->actingAs($user)->post("/calidad/indicadores/detalle/{$plain}/mediciones", ['id_periodo' => $period, 'numerador' => 5, 'denominador' => 0])->assertSessionHasErrors('denominador');
        $this->actingAs($user)->post("/calidad/indicadores/detalle/{$byCohort}/mediciones", ['id_periodo' => $period, 'numerador' => 5, 'denominador' => 10])->assertSessionHasErrors('cohorte');
        $this->assertSame(0, DB::table('calidad.medicion_indicador')->count());

        $this->actingAs($user)->post("/calidad/indicadores/detalle/{$byCohort}/mediciones", ['id_periodo' => $period, 'cohorte' => '2022-I', 'numerador' => 5, 'denominador' => 10])->assertSessionHasNoErrors();
        $this->actingAs($user)->post("/calidad/indicadores/detalle/{$byCohort}/mediciones", ['id_periodo' => $period, 'cohorte' => '2023-I', 'numerador' => 2, 'denominador' => 10])->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('calidad.medicion_indicador')->where('id_indicador', $byCohort)->count(), 'una medición por cohorte');
    }

    public function test_indicator_without_official_definition_cannot_be_calculated(): void
    {
        $indicator = $this->indicatorId('UNT', 'M01.04/PG-I7');

        $this->actingAs($this->userWithRole('director_escuela'))
            ->post("/calidad/indicadores/detalle/{$indicator}/mediciones", ['id_periodo' => $this->period(), 'numerador' => 5, 'denominador' => 10])
            ->assertSessionHasErrors('numerador');
        $this->assertSame(0, DB::table('calidad.medicion_indicador')->count());
    }

    public function test_roles_without_permission_cannot_write(): void
    {
        $student = $this->userWithRole('alumno');
        $period = $this->period();
        $indicator = $this->indicatorId('UNT', 'I-M01.01-DPA-004');
        $requirement = $this->requirementId('ICACIT', 'C1');

        $this->actingAs($student)->post("/calidad/indicadores/detalle/{$indicator}/mediciones", ['id_periodo' => $period, 'numerador' => 1, 'denominador' => 2])->assertForbidden();
        $this->actingAs($student)->post("/calidad/acreditacion/requisitos/{$requirement}/evaluaciones", ['id_periodo' => $period, 'estado' => 'no_cumple', 'sustento' => 'Sin permiso para evaluar'])->assertForbidden();
        $this->actingAs($student)->post('/calidad/acreditacion/evidencias', ['titulo' => 'x', 'permiso_acceso' => 'institucional', 'url_externa' => 'https://example.org'])->assertForbidden();
        $this->actingAs($student)->get('/calidad/acreditacion/evidencias')->assertOk()->assertDontSee('Cargar evidencia');
    }

    public function test_requirement_cannot_be_marked_compliant_without_validated_evidence(): void
    {
        $user = $this->userWithRole('director_escuela');
        $period = $this->period();
        $requirement = $this->requirementId('ICACIT', 'C1');

        $this->actingAs($user)->post("/calidad/acreditacion/requisitos/{$requirement}/evaluaciones", ['id_periodo' => $period, 'estado' => 'cumple', 'sustento' => 'Los indicadores superan las metas'])->assertSessionHasErrors('estado');
        $this->assertSame(0, DB::table('calidad.evaluacion_requisito')->count());

        $evidence = $this->evidence($user, 'validada');
        $link = DB::table('calidad.requisito_evidencia')->insertGetId(['id_requisito' => $requirement, 'id_evidencia_acred' => $evidence, 'pertinencia' => 'directa', 'justificacion' => 'Reglamento vigente', 'estado_revision' => 'pendiente'], 'id_vinculo_evidencia');

        $this->actingAs($user)->post("/calidad/acreditacion/requisitos/{$requirement}/evaluaciones", ['id_periodo' => $period, 'estado' => 'cumple', 'sustento' => 'Evidencia validada pero el vínculo no está aprobado'])->assertSessionHasErrors('estado');

        $this->actingAs($user)->post("/calidad/acreditacion/vinculos-evidencia/{$link}/revision", ['decision' => 'aprobar'])->assertSessionHasNoErrors();
        $this->actingAs($user)->post("/calidad/acreditacion/requisitos/{$requirement}/evaluaciones", ['id_periodo' => $period, 'estado' => 'cumple', 'sustento' => 'Reglamento aprobado y vigente en el periodo'])->assertSessionHasNoErrors();

        $this->assertSame('cumple', DB::table('calidad.evaluacion_requisito')->where('id_requisito', $requirement)->value('estado'));
        $this->assertSame(1, DB::table('calidad.auditoria_cambio')->where('entidad', 'evaluacion_requisito')->count());
    }

    public function test_numeric_results_alone_never_change_a_requirement_state(): void
    {
        $user = $this->userWithRole('secretaria');
        $period = $this->period();
        $indicator = $this->indicatorId('UNT', 'M01.04/PG-I6');
        $requirement = $this->requirementId('ICACIT', 'C1');

        $this->actingAs($user)->post("/calidad/indicadores/detalle/{$indicator}/mediciones", ['id_periodo' => $period, 'numerador' => 100, 'denominador' => 100]);

        $this->assertSame(0, DB::table('calidad.evaluacion_requisito')->where('id_requisito', $requirement)->count());
        $this->actingAs($user)->get("/calidad/acreditacion/requisitos/{$requirement}?periodo={$period}")->assertOk()->assertSee('Sin evaluar');
    }

    public function test_evidence_upload_is_validated_hashed_and_deduplicated(): void
    {
        Storage::fake('local');
        $user = $this->userWithRole('profesor');
        $pdf = fn (): UploadedFile => UploadedFile::fake()->createWithContent('acta.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");

        $this->actingAs($user)->post('/calidad/acreditacion/evidencias', ['titulo' => 'Acta', 'permiso_acceso' => 'institucional', 'archivo' => UploadedFile::fake()->createWithContent('virus.exe', 'MZ-fake')])->assertSessionHasErrors('archivo');
        $this->actingAs($user)->post('/calidad/acreditacion/evidencias', ['titulo' => 'Acta', 'permiso_acceso' => 'institucional'])->assertSessionHasErrors('archivo');
        $this->assertSame(0, DB::table('calidad.evidencia_acreditacion')->count());

        $this->actingAs($user)->post('/calidad/acreditacion/evidencias', ['titulo' => 'Acta del comité', 'permiso_acceso' => 'institucional', 'archivo' => $pdf()])->assertSessionHasNoErrors()->assertRedirect(route('calidad.evidences'));

        $row = DB::table('calidad.evidencia_acreditacion')->first();
        $this->assertSame('pendiente', $row->estado_validacion);
        $this->assertSame(64, strlen($row->hash_sha256));
        $this->assertNotSame('acta.pdf', basename($row->ruta_privada), 'el nombre en disco no es el del usuario');
        Storage::disk('local')->assertExists($row->ruta_privada);

        $this->actingAs($user)->post('/calidad/acreditacion/evidencias', ['titulo' => 'Acta copiada', 'permiso_acceso' => 'institucional', 'archivo' => $pdf()])->assertSessionHasErrors('archivo');
        $this->assertSame(1, DB::table('calidad.evidencia_acreditacion')->count());
    }

    public function test_evidence_access_follows_its_permission_level(): void
    {
        Storage::fake('local');
        $director = $this->userWithRole('director_escuela');
        $teacher = $this->userWithRole('profesor');
        $student = $this->userWithRole('alumno');

        Storage::disk('local')->put('calidad/evidencias/2026/secreto.pdf', '%PDF-1.4');
        $restricted = $this->evidence($director, 'pendiente', ['permiso_acceso' => 'restringido', 'tipo_fuente' => 'archivo', 'ruta_privada' => 'calidad/evidencias/2026/secreto.pdf', 'url_externa' => null, 'nombre_original' => 'secreto.pdf']);
        $institutional = $this->evidence($director, 'pendiente', ['titulo' => 'Visible para todos', 'permiso_acceso' => 'institucional']);

        $this->actingAs($director)->get("/calidad/acreditacion/evidencias/{$restricted}/descargar")->assertOk();
        $this->actingAs($teacher)->get("/calidad/acreditacion/evidencias/{$restricted}/descargar")->assertForbidden();
        $this->actingAs($student)->get("/calidad/acreditacion/evidencias/{$restricted}/descargar")->assertForbidden();
        $this->actingAs($student)->get("/calidad/acreditacion/evidencias/{$institutional}/descargar")->assertRedirect('https://example.org/evidencia');

        $this->actingAs($teacher)->get('/calidad/acreditacion/evidencias')->assertOk()->assertSee('Visible para todos')->assertDontSee('Evidencia restringida');
        $this->actingAs($director)->get('/calidad/acreditacion/evidencias')->assertOk()->assertSee('Evidencia restringida');
    }

    public function test_link_proposal_and_review_keep_provenance_and_separate_duties(): void
    {
        $teacher = $this->userWithRole('profesor');
        $director = $this->userWithRole('director_escuela');
        $requirement = $this->requirementId('ICACIT', 'C7');
        $indicator = $this->indicatorId('UNT', 'M01.05/PG-I1');

        $this->actingAs($teacher)->post("/calidad/acreditacion/requisitos/{$requirement}/vinculos-indicador", ['id_indicador' => $indicator, 'relacion' => 'parcial', 'justificacion' => 'Mide el seguimiento de egresados'])->assertSessionHasNoErrors();
        $link = DB::table('calidad.requisito_indicador')->where('id_requisito', $requirement)->where('id_indicador', $indicator)->first();
        $this->assertSame('pendiente', $link->estado_revision);
        $this->assertSame($teacher->getKey(), (int) $link->propuesto_por);

        $this->actingAs($teacher)->post("/calidad/acreditacion/vinculos-indicador/{$link->id_vinculo}/revision", ['decision' => 'aprobar'])->assertForbidden();
        $this->actingAs($teacher)->post("/calidad/acreditacion/requisitos/{$requirement}/vinculos-indicador", ['id_indicador' => $indicator, 'relacion' => 'parcial', 'justificacion' => 'Duplicado del vínculo anterior'])->assertSessionHasErrors('id_indicador');

        $this->actingAs($director)->post("/calidad/acreditacion/vinculos-indicador/{$link->id_vinculo}/revision", ['decision' => 'rechazar'])->assertSessionHasErrors('nota');
        $this->actingAs($director)->post("/calidad/acreditacion/vinculos-indicador/{$link->id_vinculo}/revision", ['decision' => 'aprobar', 'relacion' => 'directa', 'nota' => 'Confirmado con el comité'])->assertSessionHasNoErrors();

        $link = DB::table('calidad.requisito_indicador')->where('id_vinculo', $link->id_vinculo)->first();
        $this->assertSame('aprobada', $link->estado_revision);
        $this->assertSame('directa', $link->relacion);
        $this->assertSame($director->getKey(), (int) $link->revisado_por);
        $this->assertSame(['proponer', 'aprobar'], DB::table('calidad.auditoria_cambio')->where('entidad', 'requisito_indicador')->orderBy('id_auditoria')->pluck('accion')->all());
    }

    public function test_crosswalk_shows_pending_relations_and_filters_by_review_state(): void
    {
        $user = $this->userWithRole('director_escuela');

        $this->actingAs($user)->get('/calidad/mapa-procesos/correspondencias')
            ->assertOk()->assertSee('I-M01.01-DPA-004', false)->assertSee('Página 1 de 4');
        $this->get('/calidad/mapa-procesos/correspondencias?q=EXT-01&revision=pendiente')->assertOk()->assertSee('EXT-01');
        $this->actingAs($user)->get('/calidad/mapa-procesos/correspondencias?revision=aprobada')->assertOk()->assertSee('Sin correspondencias');
    }

    private function userWithRole(string $role): User
    {
        // El rol puede no existir en una base recién migrada; la prueba no depende de haber sembrado antes.
        Role::findOrCreate($role, 'web');
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function period(): int
    {
        return (int) DB::table('core.periodo_academico')->insertGetId([
            'codigo' => '2099-I', 'fecha_inicio' => '2099-03-01', 'fecha_fin' => '2099-07-31', 'estado' => 'Activo', 'anio' => 2099, 'tipo' => 'REGULAR', 'numero_semanas' => 16,
        ], 'id_periodo');
    }

    private function indicatorId(string $marco, string $code): int
    {
        return (int) DB::table('calidad.indicador as i')->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')->where('m.clave', $marco)->where('i.codigo', $code)->value('i.id_indicador');
    }

    private function requirementId(string $marco, string $code): int
    {
        return (int) DB::table('calidad.requisito as r')
            ->join('calidad.version_marco as v', 'v.id_version', '=', 'r.id_version')
            ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'v.id_marco')
            ->where('m.clave', $marco)->where('r.codigo', $code)->value('r.id_requisito');
    }

    private function indicatorCount(string $marco): int
    {
        return DB::table('calidad.indicador as i')->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'i.id_marco_origen')->where('m.clave', $marco)->count();
    }

    private function requirementCount(string $marco, string $type): int
    {
        return DB::table('calidad.requisito as r')
            ->join('calidad.version_marco as v', 'v.id_version', '=', 'r.id_version')
            ->join('calidad.marco_calidad as m', 'm.id_marco', '=', 'v.id_marco')
            ->where('m.clave', $marco)->where('r.tipo', $type)->count();
    }

    /** @param array<string, mixed> $overrides */
    private function evidence(User $owner, string $state, array $overrides = []): int
    {
        return (int) DB::table('calidad.evidencia_acreditacion')->insertGetId([
            'titulo' => 'Evidencia restringida', 'tipo_fuente' => 'url', 'url_externa' => 'https://example.org/evidencia', 'estado_validacion' => $state,
            'permiso_acceso' => 'institucional', 'id_responsable' => $owner->getKey(), ...$overrides,
        ], 'id_evidencia_acred');
    }
}
