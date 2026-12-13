<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\CriteriosNivelacionService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\NivelacionAutomatizacionService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\PerfilIngresoF1Service;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\ResultadosYCierreNivelacionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class FaseCuatroTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director;

    private User $profesor;

    private User $secretaria;

    private User $alumno1;

    private int $dimMat;

    private int $dimRed;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-16 09:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Secretaria']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Alumno Dos']),
            array_replace($personaBase, ['id_persona' => 1006, 'numero_documento' => '70001006', 'nombres' => 'Alumno Antiguo']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'director@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'secretaria@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'alumno2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 806, 'id_persona' => 1006, 'correo_institucional' => 'alumno3@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);

        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert([
            array_replace($estBase, ['id_estudiante' => 1005, 'id_persona' => 1005, 'codigo_universitario' => 'E2026005']),
            array_replace($estBase, ['id_estudiante' => 1006, 'id_persona' => 1006, 'codigo_universitario' => 'E2023006']),
        ]);
        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
        ]);

        $this->director = User::factory()->create(['email' => 'director@example.test']);
        $this->director->assignRole('director_escuela');
        $this->profesor = User::factory()->create(['email' => 'tutor1@example.test']);
        $this->profesor->assignRole('profesor');
        $this->secretaria = User::factory()->create(['email' => 'secretaria@example.test']);
        $this->secretaria->assignRole('secretaria');
        $this->alumno1 = User::factory()->create(['email' => 'alumno1@example.test']);
        $this->alumno1->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumno1->id, 'id_persona' => 1001],
            ['id_usuario' => $this->profesor->id, 'id_persona' => 1002],
            ['id_usuario' => $this->director->id, 'id_persona' => 1003],
            ['id_usuario' => $this->secretaria->id, 'id_persona' => 1004],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            'id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);
        DB::table('seguimiento_estudiante.secretaria_ambito')->insert([
            'id_persona' => 1004, 'id_escuela' => 20, 'id_periodo' => 202602,
        ]);

        $this->dimMat = (int) DB::table(CriteriosNivelacionService::DIMENSIONES)->insertGetId([
            'codigo' => 'MAT', 'nombre' => 'Matemática',
        ], 'id_dimension');
        $this->dimRed = (int) DB::table(CriteriosNivelacionService::DIMENSIONES)->insertGetId([
            'codigo' => 'RED', 'nombre' => 'Redacción',
        ], 'id_dimension');
    }

    public function test_pa4_1_f1_cero_valido_incidencia_confirmacion_reevaluacion_y_cohorte(): void
    {
        // Solo director_escuela puede configurar cohorte y criterios de diagnóstico F1
        $this->actingAs($this->profesor)->post(route('seguimiento-estudiante.nivelacion.gestion.configuracion', [20, 202602]), [
            'anio_inicio' => 2026, 'meta_eficacia_defecto' => 75, 'revision' => 0,
        ])->assertForbidden();

        $this->actingAs($this->director)->post(route('seguimiento-estudiante.nivelacion.gestion.configuracion', [20, 202602]), [
            'anio_inicio' => 2026, 'meta_eficacia_defecto' => 75, 'revision' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('seguimiento-estudiante.nivelacion.gestion.criterios.guardar', [20, 202602]), [
            'id_dimension' => $this->dimMat, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 11, 'umbral_intermedio' => 14,
            'fuente_escala' => 'Examen de Admisión', 'referencia_aprobacion' => 'RD-010-2026', 'estado' => 'Vigente',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.criterios.guardar', [20, 202602]), [
            'id_dimension' => $this->dimRed, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 11, 'umbral_intermedio' => 14,
            'fuente_escala' => 'Examen de Admisión', 'referencia_aprobacion' => 'RD-011-2026', 'estado' => 'Vigente',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Cohorte anterior (2023 < 2026) se registra como ANTECEDENTE_NO_RETROACTIVO sin exigir F1 completo
        $f1 = app(PerfilIngresoF1Service::class);
        $revAntiguo = $f1->recepcionar($this->secretaria, 1006, 202602, [
            'fuente' => 'Histórico', 'referencia' => 'REG-2023', 'fecha_corte' => '2026-11-10',
            'anio_ingreso' => 2023, 'evaluaciones' => [],
        ]);
        $this->assertSame('ANTECEDENTE_NO_RETROACTIVO', $revAntiguo->alcance);
        $this->assertDatabaseMissing(PerfilIngresoF1Service::INCIDENCIAS, [
            'id_estudiante' => 1006, 'estado' => 'Abierta',
        ]);

        // Ingresante 2026: MAT=0 válido (BAJO), RED ausente -> Incompleto + incidencia abierta + bloquea confirmación
        $csvIncompleto = <<<'CSV'
            codigo_estudiante,dimension,puntaje,escala_min,escala_max,anio_ingreso
            E2026001,MAT,0,0,20,2026
            E2026001,RED,,0,20,2026
            CSV;
        $this->actingAs($this->secretaria)->post(route('seguimiento-estudiante.nivelacion.gestion.f1.csv', [20, 202602]), [
            'fuente' => 'Admisión', 'referencia' => 'ACTA-01', 'fecha_corte' => '2026-11-15', 'csv' => $csvIncompleto,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas(PerfilIngresoF1Service::PERFILES, ['id_estudiante' => 1001, 'estado' => 'Incompleto', 'version_actual' => 1]);
        $this->assertDatabaseHas(PerfilIngresoF1Service::INCIDENCIAS, [
            'id_estudiante' => 1001, 'id_dimension' => $this->dimRed, 'codigo_error' => 'AREA_NO_RECIBIDA', 'estado' => 'Abierta',
        ]);
        $this->assertDatabaseHas(NivelacionAutomatizacionService::DIAGNOSTICOS, [
            'id_estudiante' => 1001, 'nivel' => 'BAJO', 'obligatoriedad' => 'OBLIGATORIO',
        ]);
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.nivelacion.gestion.f1.confirmar', [20, 202602, 1001]), [
            'version' => 1,
        ])->assertSessionHasErrors('estado');

        // Completar RED=12 (INTERMEDIO / VOLUNTARIO) conserva puntaje MAT=0, resuelve incidencia y habilita confirmación
        $csvCompleto = <<<'CSV'
            codigo_estudiante,dimension,puntaje,escala_min,escala_max,anio_ingreso
            E2026001,MAT,0,0,20,2026
            E2026001,RED,12,0,20,2026
            CSV;
        $this->actingAs($this->secretaria)->post(route('seguimiento-estudiante.nivelacion.gestion.f1.csv', [20, 202602]), [
            'fuente' => 'Admisión', 'referencia' => 'ACTA-02', 'fecha_corte' => '2026-11-16', 'csv' => $csvCompleto,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas(PerfilIngresoF1Service::INCIDENCIAS, [
            'id_estudiante' => 1001, 'id_dimension' => $this->dimRed, 'estado' => 'Resuelta',
        ]);
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.nivelacion.gestion.f1.confirmar', [20, 202602, 1001]), [
            'version' => 2,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas(PerfilIngresoF1Service::PERFILES, ['id_estudiante' => 1001, 'estado' => 'Confirmado', 'version_actual' => 2]);

        // Cambiar criterio RED tras confirmar invalida confirmación previa al reevaluar y conserva historial v1..v3
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.criterios.guardar', [20, 202602]), [
            'id_dimension' => $this->dimRed, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 13, 'umbral_intermedio' => 15,
            'fuente_escala' => 'Examen de Admisión', 'referencia_aprobacion' => 'RD-022-2026', 'estado' => 'Vigente',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.f1.reevaluar', [20, 202602, 1001]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas(PerfilIngresoF1Service::PERFILES, ['id_estudiante' => 1001, 'estado' => 'Pendiente confirmación', 'version_actual' => 3]);
        $this->assertDatabaseCount(PerfilIngresoF1Service::REVISIONES, 4); // 1 del antiguo + 3 del ingresante
    }

    public function test_pa4_2_f2_elegibilidad_obligatoria_vs_opcional_resultados_oficiales_y_cierre_f3(): void
    {
        app(CriteriosNivelacionService::class)->registrarCriterio($this->director, 20, 202602, [
            'id_dimension' => $this->dimMat, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 11, 'umbral_intermedio' => 14,
            'fuente_escala' => 'Admisión', 'referencia_aprobacion' => 'RD-015-2026', 'estado' => 'Vigente',
        ]);

        // 1001 con MAT=8 (BAJO -> OBLIGATORIO); 1005 con MAT=12 (INTERMEDIO -> VOLUNTARIO)
        $f1 = app(PerfilIngresoF1Service::class);
        $f1->recepcionar($this->secretaria, 1001, 202602, [
            'fuente' => 'Admisión', 'referencia' => 'ACTA-M1', 'fecha_corte' => '2026-11-15', 'anio_ingreso' => 2026,
            'evaluaciones' => [['dimension' => 'MAT', 'puntaje' => 8, 'escala_min' => 0, 'escala_max' => 20]],
        ]);
        $f1->recepcionar($this->secretaria, 1005, 202602, [
            'fuente' => 'Admisión', 'referencia' => 'ACTA-M2', 'fecha_corte' => '2026-11-15', 'anio_ingreso' => 2026,
            'evaluaciones' => [['dimension' => 'MAT', 'puntaje' => 12, 'escala_min' => 0, 'escala_max' => 20]],
        ]);
        $f1->confirmar($this->director, 1003, 1001, 202602, 1);
        $f1->confirmar($this->director, 1003, 1005, 202602, 1);

        // Crear F2 y validar requisitos de publicación (falla sin grupo/sesiones/criterios al 100%)
        $auto = app(NivelacionAutomatizacionService::class);
        $progId = $auto->crearPrograma($this->director, 1003, 20, 202602, [
            'id_dimension' => $this->dimMat, 'nombre' => 'Nivelación Matemática 2026',
            'fecha_inicio' => '2026-11-16', 'fecha_fin' => '2026-12-10', 'meta_eficacia' => 80,
        ]);
        $grupoId = $auto->agregarGrupo(1003, $progId, 'MAT-A', 101, 25);
        try {
            $auto->publicarPrograma(1003, $progId);
            $this->fail('No debió permitir publicar sin sesiones ni criterios al 100%.');
        } catch (ValidationException) {
        }

        $auto->agregarSesion(1003, $grupoId, '2026-11-18', 'Álgebra básica');
        $auto->definirCriteriosEvaluacion(1003, $progId, [['nombre' => 'Examen Final', 'peso' => 100]]);

        // Al publicar, solo BAJO (1001) entra automáticamente una sola vez; INTERMEDIO (1005) permanece opcional
        $resPub = $auto->publicarPrograma(1003, $progId);
        $this->assertSame(1, $resPub['inscritos']);
        $this->assertDatabaseHas(NivelacionAutomatizacionService::PARTICIPANTES, [
            'id_grupo' => $grupoId, 'id_estudiante' => 1001, 'origen' => 'AUTOMATICA',
        ]);
        $this->assertDatabaseMissing(NivelacionAutomatizacionService::PARTICIPANTES, [
            'id_grupo' => $grupoId, 'id_estudiante' => 1005,
        ]);

        // Repetir conciliación / comando horario no duplica inscripción obligatoria
        $this->artisan('seguimiento-estudiante:conciliar-nivelacion')->assertExitCode(0);
        $this->assertSame(1, DB::table(NivelacionAutomatizacionService::PARTICIPANTES)->where('id_grupo', $grupoId)->count());

        // Recepción oficial de evaluación: nota incompleta abre incidencia y bloquea cierre F3 (sin requerir asistencia)
        $resSrv = app(ResultadosYCierreNivelacionService::class);
        $resSrv->recibirEvaluacion($this->secretaria, $progId, [
            'codigo_estudiante' => 'E2026001', 'criterio' => 'Examen Final',
            'nota_inicial' => 8, 'nota_final' => null,
            'fuente' => 'Evaluación Oficial', 'referencia' => 'EV-01', 'observado_en' => '2026-11-20 10:00:00',
        ]);
        $this->assertDatabaseHas(PerfilIngresoF1Service::INCIDENCIAS, [
            'tipo' => 'F3_EVALUACION', 'id_estudiante' => 1001, 'codigo_error' => 'EVALUACION_FINAL_NO_RECIBIDA', 'estado' => 'Abierta',
        ]);
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.nivelacion.gestion.programas.cierre', [20, 202602, $progId]))
            ->assertSessionHasErrors('cierre');

        // Rechaza entrega con fecha anterior a la ya procesada
        try {
            $resSrv->recibirEvaluacion($this->secretaria, $progId, [
                'codigo_estudiante' => 'E2026001', 'criterio' => 'Examen Final', 'nota_final' => 15,
                'fuente' => 'Evaluación Oficial', 'referencia' => 'EV-OLD', 'observado_en' => '2026-11-19 10:00:00',
            ]);
            $this->fail('Debió rechazar entrega anacrónica.');
        } catch (ValidationException) {
        }

        // Entrega completa resuelve incidencia, publica nota, habilita F3 y alumno consulta su ficha
        $resSrv->recibirEvaluacion($this->secretaria, $progId, [
            'codigo_estudiante' => 'E2026001', 'criterio' => 'Examen Final',
            'nota_inicial' => 8, 'nota_final' => 15,
            'fuente' => 'Evaluación Oficial', 'referencia' => 'EV-02', 'observado_en' => '2026-11-21 10:00:00',
        ]);
        $this->actingAs($this->director)->post(route('seguimiento-estudiante.nivelacion.gestion.programas.cierre', [20, 202602, $progId]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas(NivelacionAutomatizacionService::PROGRAMAS, [
            'id_programa' => $progId, 'estado' => 'Finalizado', 'version_cierre' => 1,
        ]);
        $this->assertDatabaseHas(NivelacionAutomatizacionService::PARTICIPANTES, [
            'id_grupo' => $grupoId, 'id_estudiante' => 1001, 'estado' => 'Finalizado',
        ]);

        // PDF del cierre F3 para Coordinación y consulta del alumno en su vista personal
        $this->get(route('seguimiento-estudiante.nivelacion.gestion', [$progId, 'informe']))->assertOk();
        $this->actingAs($this->alumno1)->get(route('seguimiento-estudiante.nivelacion.ingreso'))
            ->assertOk()->assertSee('Nivelación Matemática 2026')->assertSee('15.00');
    }
}
