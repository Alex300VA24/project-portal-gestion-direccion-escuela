<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\Calidad\Services\IndicatorEngine;
use App\Modules\Calidad\Services\MeasurementService;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Indicadores\IndicadoresSeguimientoService;
use App\Modules\SeguimientoEstudiante\Services\Informes\InformeF7Service;
use App\Modules\SeguimientoEstudiante\Services\Prediccion\PilotoPredictivoService;
use App\Modules\SeguimientoEstudiante\Services\Sat\ContinuidadService;
use App\Modules\SeguimientoEstudiante\Services\Sat\CorteSat;
use App\Modules\SeguimientoEstudiante\Services\Sat\ExpedienteLongitudinalService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\DerivacionBienestarService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\SeguimientoIndividualService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class FaseCincoTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director;

    private User $profesor;

    private User $alumno1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-20 10:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Profesor Dos']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'director@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'prof2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);
        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
            ['id_docente' => 102, 'id_persona' => 1004, 'id_departamento' => 30, 'codigo_docente' => 'D102', 'estado' => 'Activo'],
        ]);

        $this->director = User::factory()->create(['email' => 'director@example.test']);
        $this->director->assignRole('director_escuela');
        $this->profesor = User::factory()->create(['email' => 'tutor1@example.test']);
        $this->profesor->assignRole('profesor');
        $this->alumno1 = User::factory()->create(['email' => 'alumno1@example.test']);
        $this->alumno1->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumno1->id, 'id_persona' => 1001],
            ['id_usuario' => $this->profesor->id, 'id_persona' => 1002],
            ['id_usuario' => $this->director->id, 'id_persona' => 1003],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            'id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        DB::table('seguimiento_estudiante.tutor_habilitado')->insert([
            ['id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 20],
            ['id_docente' => 102, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 20],
        ]);
    }

    public function test_pa5_1_f7_tutoria_y_consejeria_con_conteos_revision_y_mejora_en_calidad(): void
    {
        $asigId = DB::table('seguimiento_estudiante.tutor_asignacion')->insertGetId([
            'id_docente' => 101, 'id_estudiante' => 1001, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-11-01',
        ], 'id_asignacion');
        $tipo = DB::table('seguimiento_estudiante.tipo_atencion')->insertGetId(['nombre' => 'Tutoría'], 'id_tipo_atencion');
        $sol1 = DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'tipo' => 'Tutoria', 'asunto' => 'Atención F7', 'estado' => 'Atendida',
        ], 'id_solicitud');
        $at1 = DB::table('seguimiento_estudiante.atencion')->insertGetId([
            'id_asignacion' => $asigId, 'id_tipo_atencion' => $tipo, 'id_solicitud' => $sol1,
            'fecha_hora' => '2026-11-10T10:00:00-05:00', 'duracion_minutos' => 30, 'resultado' => 'ATENDIDA',
            'observaciones' => 'Nota privada confidencial',
        ], 'id_atencion');
        DB::table(SeguimientoIndividualService::TABLA)->insert([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_atencion_origen' => $at1,
            'objetivo' => 'Seguimiento', 'creado_por' => $this->profesor->id, 'creado_en' => '2026-11-11T10:00:00-05:00',
        ]);
        DB::table(DerivacionBienestarService::TABLA)->insert([
            'clave_envio' => 'f6-test-1', 'id_atencion' => $at1, 'id_estudiante' => 1001, 'id_escuela' => 20, 'id_periodo' => 202602,
            'area_destino' => 'Psicología', 'motivo' => 'Apoyo', 'resumen_academico' => 'Resumen',
            'fecha_remision' => '2026-11-12T10:00:00-05:00', 'fecha_limite' => '2026-11-27', 'registrado_por' => $this->profesor->id,
        ]);

        // Consejería del profesor 101 también tiene atención en su sección
        $actId = DB::table('gestion_horarios.actividad_academica')->insertGetId([
            'id_seccion' => 901, 'tipo_actividad' => 'TEORIA', 'dia_semana' => 'LUNES', 'hora_inicio' => '08:00', 'hora_fin' => '10:00',
        ], 'id_actividad');
        DB::table('gestion_horarios.asignacion_docente')->insert([
            'id_actividad' => $actId, 'id_docente' => 101, 'estado' => 'CONFIRMADA',
        ]);
        $solC = DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'id_seccion' => 901, 'tipo' => 'Consejeria', 'asunto' => 'Consejería', 'estado' => 'Atendida',
        ], 'id_solicitud');
        DB::table('seguimiento_estudiante.atencion')->insert([
            'id_docente_consejero' => 101, 'id_seccion' => 901, 'id_tipo_atencion' => $tipo, 'id_solicitud' => $solC,
            'fecha_hora' => '2026-11-13T10:00:00-05:00', 'duracion_minutos' => 30, 'resultado' => 'ATENDIDA',
        ]);

        $f7 = app(InformeF7Service::class);
        $fuenteTut = $f7->fuenteEvidencia(101, 20, 202602, 'Tutoria', '2026-11-01', '2026-11-20');
        $this->assertSame(1, $fuenteTut['conteos']['atendidas']);
        $this->assertSame(1, $fuenteTut['conteos']['seguimientos']);
        $this->assertSame(1, $fuenteTut['conteos']['derivaciones']);

        // Presentar F7 Tutoría y F7 Consejería
        $this->actingAs($this->profesor)->post(route('seguimiento-estudiante.informes.guardar', [20, 202602]), [
            'tipo' => 'Tutoria', 'fecha_desde' => '2026-11-01', 'fecha_hasta' => '2026-11-20',
            'antecedentes' => 'Inicio de tutorías', 'objetivos' => 'Acompañar estudiantes',
            'resultados' => 'Una atención y seguimiento', 'conclusiones' => 'Avance positivo',
            'huella_esperada' => $fuenteTut['huella'], 'accion' => 'presentar',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $f7TutId = DB::table(InformeF7Service::TABLA)->where('tipo', 'Tutoria')->value('id');
        // Un borrador de otro docente (102) queda fuera del consolidado
        $borradorId = $f7->guardar($this->profesor, 1004, 20, 202602, 'Tutoria', [
            'fecha_desde' => '2026-11-01', 'fecha_hasta' => '2026-11-20', 'antecedentes' => 'Borrador',
        ], false);

        // Coordinación/Dirección recibe F7 Tutoría
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.informes.revisar', $f7TutId), [
            'decision' => 'Recibido',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // F7 Consejería lo revisa directo Dirección sin intervención de Coordinación
        $fuenteCons = $f7->fuenteEvidencia(101, 20, 202602, 'Consejeria', '2026-11-01', '2026-11-20');
        $this->actingAs($this->profesor)->post(route('seguimiento-estudiante.informes.guardar', [20, 202602]), [
            'tipo' => 'Consejeria', 'fecha_desde' => '2026-11-01', 'fecha_hasta' => '2026-11-20',
            'antecedentes' => 'Curso 901', 'objetivos' => 'Reforzar temas',
            'resultados' => 'Una sesión atendida', 'conclusiones' => 'Cierre consejería',
            'huella_esperada' => $fuenteCons['huella'], 'accion' => 'presentar',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $f7ConsId = DB::table(InformeF7Service::TABLA)->where('tipo', 'Consejeria')->value('id');
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.informes.revisar', $f7ConsId), [
            'decision' => 'Recibido',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Consolidar General + registrar plan/acción directamente en Calidad (sin duplicar tabla en Seguimiento)
        $this->post(route('seguimiento-estudiante.informes.consolidar', [20, 202602]), [
            'tipo' => 'General', 'con_mejora' => 1,
            'titulo' => 'Plan de refuerzo F7 2026-02',
            'descripcion' => 'Acción derivada del consolidado F7',
            'hallazgo' => 'Demanda de asesoría en matemáticas',
            'accion_descripcion' => 'Programar sesiones grupales preventivas',
            'fecha_limite' => '2026-12-15',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $consolidado = DB::table(InformeF7Service::CONSOLIDADOS)->first();
        $resumen = json_decode((string) $consolidado->resumen_json, true);
        $ids = json_decode((string) $consolidado->informes_ids, true);
        $this->assertSame(2, $resumen['informes']);
        $this->assertSame(2, $resumen['atendidas']);
        $this->assertNotContains($borradorId, $ids);
        $this->assertNotNull($consolidado->id_plan_mejora);
        $this->assertDatabaseHas('calidad.plan_mejora', ['id_plan_mejora' => $consolidado->id_plan_mejora]);
        $this->assertDatabaseHas('calidad.accion_mejora', ['id_plan_mejora' => $consolidado->id_plan_mejora]);
    }

    public function test_pa5_2_indicadores_i1_a_i8_reglas_y_envio_a_calidad(): void
    {
        // Numerador 0 válido en I5 (sin nivel NEGRA/ROJA sobre criterio evaluado) y datos reales en continuidad (I4)
        $critSat = DB::table(CorteSat::CRITERIOS)->insertGetId([
            'id_escuela' => 20, 'id_periodo' => 202602, 'revision' => 1, 'corte' => '2026-11-15',
            'fuente' => 'RD-01', 'reglas' => '{}', 'aprobado_por' => $this->director->id,
        ]);
        DB::table(CorteSat::EVALUACIONES)->insert([
            ['id_criterio' => $critSat, 'id_estudiante' => 1001, 'id_seccion' => 901, 'nivel' => 'AMARILLA', 'evidencia' => '{}', 'huella' => str_repeat('z', 64)],
        ]);
        DB::table(ContinuidadService::REGISTROS)->insert([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'estado' => 'NO_MATRICULADO',
            'fuente_completa' => true, 'sin_causa_oficial' => true,
            'observado_en' => now(), 'fuente' => 'GestionMatriculas', 'huella' => str_repeat('h', 64),
        ]);
        DB::table(ExpedienteLongitudinalService::TABLA)->insert([
            'id_estudiante' => 1001, 'ciclo' => 'CERRADO', 'actualizado_en' => now(),
        ]);

        // I4 sin metodología aprobada en Calidad queda pendiente_definicion (bloqueado)
        $srv = app(IndicadoresSeguimientoService::class);
        $res1 = collect($srv->sincronizarACalidad($this->director, 20, 202602, '2026'))->keyBy('codigo');
        $this->assertSame(0.0, $res1['M01.04/PG-I5']['value']);
        $this->assertSame(IndicatorEngine::NOT_CALCULABLE, $res1['M01.04/PG-I2']['state']);
        $this->assertSame(IndicatorEngine::PENDING_DEFINITION, $res1['M01.04/PG-I4']['state']);

        // Validar medición I5 en Calidad y luego aprobar método I4; una corrección preserva auditoría en Calidad
        app(MeasurementService::class)->validate($res1['M01.04/PG-I5']['id'], 'validar', $this->director->id);
        DB::table('calidad.indicador')->where('codigo', 'M01.04/PG-I4')->update(['estado_validacion' => 'verificado']);

        $res2 = collect($srv->sincronizarACalidad($this->director, 20, 202602, '2026'))->keyBy('codigo');
        $this->assertSame(IndicatorEngine::CALCULATED, $res2['M01.04/PG-I4']['state']);
        $this->assertSame(100.0, $res2['M01.04/PG-I4']['value']);
        $this->assertDatabaseHas('calidad.medicion_indicador', [
            'id_medicion' => $res2['M01.04/PG-I4']['id'], 'origen_datos' => 'seguimiento_estudiante',
        ]);
    }

    public function test_pa5_3_piloto_predictivo_suficiencia_y_modo_sombra_con_sklearn(): void
    {
        $piloto = app(PilotoPredictivoService::class);

        // Con <3 períodos cerrados informa insuficiencia de períodos
        $insuf = $piloto->ejecutar($this->director, 20, 202602, [
            'unidad' => 'PARCIAL 1', 'cupo' => 5,
            'periodos' => [
                ['periodo' => '2025-I', 'closed' => true, 'rows' => [['course' => 'MAT101', 'grade' => 12, 'attempt' => 1, 'absence' => 1, 'label' => 0]]],
                ['periodo' => '2025-II', 'closed' => true, 'rows' => [['course' => 'MAT101', 'grade' => 8, 'attempt' => 2, 'absence' => 4, 'label' => 1]]],
            ],
        ]);
        $this->assertSame('Insuficiente', $insuf->estado);
        $this->assertSame('periodos', $insuf->razon_insuficiencia);

        // Con 3 períodos cerrados y >=10 casos por clase + 1 abierto ejecuta scikit-learn en modo sombra
        $generar = function (int $seed): array {
            $rows = [];
            for ($i = 0; $i < 12; $i++) {
                $rows[] = ['course' => 'MAT101', 'grade' => 14.0 + (($i + $seed) % 4), 'attempt' => 1, 'absence' => 1.0, 'label' => 0];
                $rows[] = ['course' => 'MAT101', 'grade' => 7.0 + (($i + $seed) % 3), 'attempt' => 2, 'absence' => 5.0, 'label' => 1];
            }

            return $rows;
        };

        $corrida = $piloto->ejecutar($this->director, 20, 202602, [
            'unidad' => 'PARCIAL 1', 'cupo' => 8,
            'periodos' => [
                ['periodo' => '2025-I', 'closed' => true, 'rows' => $generar(1)],
                ['periodo' => '2025-II', 'closed' => true, 'rows' => $generar(2)],
                ['periodo' => '2026-I', 'closed' => true, 'rows' => $generar(3)],
                ['periodo' => '2026-II', 'closed' => false, 'rows' => [
                    ['course' => 'MAT101', 'grade' => 7.5, 'attempt' => 2, 'absence' => 5.0, 'label' => null],
                    ['course' => 'MAT101', 'grade' => 16.0, 'attempt' => 1, 'absence' => 0.0, 'label' => null],
                ]],
            ],
        ]);

        $this->assertSame('Evaluado', $corrida->estado);
        $out = json_decode((string) $corrida->resultado_json, true);
        $this->assertTrue($out['modo_sombra']);
        $this->assertArrayHasKey('logistic', $out['metrics']);
        $this->assertArrayHasKey('historical', $out['metrics']);
        $this->assertDatabaseCount('seguimiento_estudiante.tutor_asignacion', 0);

        // No permite incluir notas finales en el piloto
        try {
            $piloto->ejecutar($this->director, 20, 202602, [
                'unidad' => 'FINAL', 'cupo' => 5,
                'periodos' => [['periodo' => '2026-I', 'closed' => true, 'rows' => []]],
            ]);
            $this->fail('Debió rechazar unidad FINAL.');
        } catch (ValidationException) {
        }
    }
}
