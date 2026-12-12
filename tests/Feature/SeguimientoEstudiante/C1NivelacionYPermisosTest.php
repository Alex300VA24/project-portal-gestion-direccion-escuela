<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\CriteriosNivelacionService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\NivelacionAutomatizacionService;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\PerfilIngresoF1Service;
use App\Modules\SeguimientoEstudiante\Services\Nivelacion\ResultadosYCierreNivelacionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class C1NivelacionYPermisosTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director20;

    private User $coordinador20;

    private User $docenteSinAmbito;

    private User $secretaria20;

    private User $alumno1;

    private User $alumno2;

    private User $alumno3;

    private int $dimMat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-16 09:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        DB::table('core.escuela_profesional')->insert([
            'id_escuela' => 21, 'id_facultad' => 10, 'codigo' => 'EP-OTR', 'nombre' => 'Otra Escuela', 'estado' => 'Activo',
        ]);
        DB::table('core.periodo_academico')->insert([
            'id_periodo' => 202601, 'codigo' => '2026-I', 'anio' => 2026,
            'tipo' => 'I', 'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-07-01', 'numero_semanas' => 17, 'estado' => 'Cerrado',
        ]);

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director 20']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Coordinador Docente']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Secretaria 20']),
            array_replace($personaBase, ['id_persona' => 1006, 'numero_documento' => '70001006', 'nombres' => 'Alumno Dos']),
            array_replace($personaBase, ['id_persona' => 1007, 'numero_documento' => '70001007', 'nombres' => 'Alumno Tres']),
            array_replace($personaBase, ['id_persona' => 1008, 'numero_documento' => '70001008', 'nombres' => 'Alumno Esc 21']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'dir20@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'coord20@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'sec20@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 806, 'id_persona' => 1006, 'correo_institucional' => 'alumno2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 807, 'id_persona' => 1007, 'correo_institucional' => 'alumno3@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 808, 'id_persona' => 1008, 'correo_institucional' => 'alumno21@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);

        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert([
            array_replace($estBase, ['id_estudiante' => 1005, 'id_persona' => 1006, 'codigo_universitario' => 'E2026005']),
            array_replace($estBase, ['id_estudiante' => 1006, 'id_persona' => 1007, 'codigo_universitario' => 'E2026006']),
            array_replace($estBase, ['id_estudiante' => 1007, 'id_persona' => 1008, 'id_escuela' => 21, 'codigo_universitario' => 'E2026007']),
        ]);
        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
            ['id_docente' => 102, 'id_persona' => 1004, 'id_departamento' => 30, 'codigo_docente' => 'D102', 'estado' => 'Activo'],
        ]);

        $this->director20 = User::factory()->create(['email' => 'dir20@example.test']);
        $this->director20->assignRole('director_escuela');
        $this->coordinador20 = User::factory()->create(['email' => 'coord20@example.test']);
        $this->coordinador20->assignRole('profesor');
        $this->docenteSinAmbito = User::factory()->create(['email' => 'tutor1@example.test']);
        $this->docenteSinAmbito->assignRole('profesor');
        $this->secretaria20 = User::factory()->create(['email' => 'sec20@example.test']);
        $this->secretaria20->assignRole('secretaria');
        $this->alumno1 = User::factory()->create(['email' => 'alumno1@example.test']);
        $this->alumno1->assignRole('alumno');
        $this->alumno2 = User::factory()->create(['email' => 'alumno2@example.test']);
        $this->alumno2->assignRole('alumno');
        $this->alumno3 = User::factory()->create(['email' => 'alumno3@example.test']);
        $this->alumno3->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumno1->id, 'id_persona' => 1001],
            ['id_usuario' => $this->docenteSinAmbito->id, 'id_persona' => 1002],
            ['id_usuario' => $this->director20->id, 'id_persona' => 1003],
            ['id_usuario' => $this->coordinador20->id, 'id_persona' => 1004],
            ['id_usuario' => $this->secretaria20->id, 'id_persona' => 1005],
            ['id_usuario' => $this->alumno2->id, 'id_persona' => 1006],
            ['id_usuario' => $this->alumno3->id, 'id_persona' => 1007],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            ['id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602],
            ['id_persona' => 1004, 'id_escuela' => 20, 'id_periodo' => 202602],
        ]);
        DB::table('seguimiento_estudiante.secretaria_ambito')->insert([
            ['id_persona' => 1005, 'id_escuela' => 20, 'id_periodo' => 202602],
        ]);

        $this->dimMat = (int) DB::table(CriteriosNivelacionService::DIMENSIONES)->insertGetId([
            'codigo' => 'MAT', 'nombre' => 'Matemática',
        ], 'id_dimension');
    }

    public function test_inscripcion_f2_invariante_en_lima_cupos_y_voluntario(): void
    {
        DB::statement("SET TIME ZONE 'America/Lima'");

        app(CriteriosNivelacionService::class)->registrarCriterio($this->director20, 20, 202602, [
            'id_dimension' => $this->dimMat, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 11, 'umbral_intermedio' => 14,
            'fuente_escala' => 'Admisión', 'referencia_aprobacion' => 'RD-030-2026', 'estado' => 'Vigente',
        ]);

        $f1 = app(PerfilIngresoF1Service::class);
        // 1001 y 1005 con BAJO (OBLIGATORIO); 1006 con INTERMEDIO (VOLUNTARIO)
        foreach ([[1001, 7, 'REF-A1'], [1005, 9, 'REF-A2'], [1006, 12, 'REF-A3']] as [$estId, $nota, $ref]) {
            $f1->recepcionar($this->secretaria20, $estId, 202602, [
                'fuente' => 'Admisión', 'referencia' => $ref, 'fecha_corte' => '2026-11-15', 'anio_ingreso' => 2026,
                'evaluaciones' => [['dimension' => 'MAT', 'puntaje' => $nota, 'escala_min' => 0, 'escala_max' => 20]],
            ]);
            $f1->confirmar($this->coordinador20, 1004, $estId, 202602, 1, 20);
        }

        // Programa con 1 solo cupo: al publicar en sesión PostgreSQL America/Lima, 1001 entra y 1005 queda PENDIENTE_OFERTA; 1006 NO entra automáticamente
        $auto = app(NivelacionAutomatizacionService::class);
        $prog1 = $auto->crearPrograma($this->coordinador20, 1004, 20, 202602, [
            'id_dimension' => $this->dimMat, 'nombre' => 'Nivelación MAT Grupo 1',
            'fecha_inicio' => '2026-11-16', 'fecha_fin' => '2026-12-10',
        ]);
        $grupo1 = $auto->agregarGrupo(1004, $prog1, 'MAT-1', 101, 1);
        $auto->agregarSesion(1004, $grupo1, '2026-11-18', 'Inducción');
        $auto->definirCriteriosEvaluacion(1004, $prog1, [['nombre' => 'Final', 'peso' => 100]]);

        $this->actingAs($this->coordinador20)
            ->post(route('seguimiento-estudiante.nivelacion.gestion.programas.publicar', [20, 202602, $prog1]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas(NivelacionAutomatizacionService::PARTICIPANTES, [
            'id_grupo' => $grupo1, 'id_estudiante' => 1001, 'origen' => 'AUTOMATICA',
        ]);
        $this->assertDatabaseHas(NivelacionAutomatizacionService::DIAGNOSTICOS, [
            'id_estudiante' => 1005, 'nivel' => 'BAJO', 'estado_ubicacion' => 'PENDIENTE_OFERTA',
        ]);
        $this->assertDatabaseMissing(NivelacionAutomatizacionService::PARTICIPANTES, ['id_estudiante' => 1006]);

        // Reconciliar nuevamente no duplica a 1001 y mantiene a 1005 pendiente
        $this->artisan('seguimiento-estudiante:conciliar-nivelacion')->assertExitCode(0);
        $this->assertSame(1, DB::table(NivelacionAutomatizacionService::PARTICIPANTES)->where('id_grupo', $grupo1)->count());

        // Intento voluntario en grupo lleno rechaza; al abrir segundo programa con cupo libre, conciliación ubica al pendiente 1005 y 1006 puede inscribirse voluntariamente desde la vista
        $this->actingAs($this->alumno3)->post(route('seguimiento-estudiante.nivelacion.voluntario', $grupo1), [
            'id_estudiante' => 1006,
        ])->assertSessionHasErrors('grupo');

        $prog2 = $auto->crearPrograma($this->coordinador20, 1004, 20, 202602, [
            'id_dimension' => $this->dimMat, 'nombre' => 'Nivelación MAT Grupo 2',
            'fecha_inicio' => '2026-11-16', 'fecha_fin' => '2026-12-10',
        ]);
        $grupo2 = $auto->agregarGrupo(1004, $prog2, 'MAT-2', 102, 5);
        $auto->agregarSesion(1004, $grupo2, '2026-11-19', 'Refuerzo');
        $auto->definirCriteriosEvaluacion(1004, $prog2, [['nombre' => 'Final', 'peso' => 100]]);
        $auto->publicarPrograma(1004, $prog2, 20, 202602);

        $this->assertDatabaseHas(NivelacionAutomatizacionService::PARTICIPANTES, [
            'id_grupo' => $grupo2, 'id_estudiante' => 1005, 'origen' => 'AUTOMATICA',
        ]);

        // Vista personal de alumno3 (INTERMEDIO) muestra oferta voluntaria y permite inscribirse una vez sin duplicar en otro grupo
        $this->actingAs($this->alumno3)->get(route('seguimiento-estudiante.nivelacion.ingreso'))
            ->assertOk()->assertSee('Nivelación MAT Grupo 2')->assertSee('Inscribirme voluntariamente');
        $this->post(route('seguimiento-estudiante.nivelacion.voluntario', $grupo2), [
            'id_estudiante' => 1006,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas(NivelacionAutomatizacionService::PARTICIPANTES, [
            'id_grupo' => $grupo2, 'id_estudiante' => 1006, 'origen' => 'VOLUNTARIA',
        ]);
    }

    public function test_matriz_permisos_ambitos_y_evidencia_correccion_f3(): void
    {
        // Docente sin ámbito ni dirección bloqueado en gestión; SAT y criterios exclusivos de director_escuela en su ámbito
        $this->actingAs($this->docenteSinAmbito)->get(route('seguimiento-estudiante.nivelacion.gestion.index'))->assertForbidden();
        $this->get(route('seguimiento-estudiante.nivelacion.gestion.mostrar', [20, 202602]))->assertNotFound();

        $this->actingAs($this->coordinador20)->get(route('seguimiento-estudiante.sat.mostrar', [20, 202602]))->assertForbidden();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.configuracion', [20, 202602]), [
            'anio_inicio' => 2026, 'meta_eficacia_defecto' => 80, 'revision' => 0,
        ])->assertForbidden();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.criterios.guardar', [20, 202602]), [
            'id_dimension' => $this->dimMat, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 11, 'umbral_intermedio' => 14, 'fuente_escala' => 'Admisión',
            'referencia_aprobacion' => 'RD-NO-AUT', 'estado' => 'Vigente',
        ])->assertForbidden();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.f1.csv', [20, 202602]), [
            'fuente' => 'Admisión', 'referencia' => 'CSV-COORD', 'fecha_corte' => '2026-11-16', 'csv' => "codigo_estudiante,dimension,puntaje\nE2026001,MAT,8",
        ])->assertForbidden();

        // Director de escuela 20 aprueba configuración y criterio en 20/202602, pero no puede invadir escuela 21 ni período 202601
        $this->actingAs($this->director20)->post(route('seguimiento-estudiante.nivelacion.gestion.criterios.guardar', [21, 202602]), [
            'id_dimension' => $this->dimMat, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 11, 'umbral_intermedio' => 14, 'fuente_escala' => 'Admisión',
            'referencia_aprobacion' => 'RD-OTR', 'estado' => 'Vigente',
        ])->assertNotFound();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.criterios.guardar', [20, 202602]), [
            'id_dimension' => $this->dimMat, 'escala_min' => 0, 'escala_max' => 20,
            'umbral_bajo' => 11, 'umbral_intermedio' => 14, 'fuente_escala' => 'Admisión',
            'referencia_aprobacion' => 'RD-031-2026', 'estado' => 'Vigente',
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Secretaría accede a gestión en su ámbito, recibe CSV F1 en escuela 20, no en 21, y no puede confirmar F1 ni cerrar F3
        $this->actingAs($this->secretaria20)->get(route('seguimiento-estudiante.nivelacion.gestion.index'))->assertOk();
        $this->get(route('seguimiento-estudiante.nivelacion.gestion.mostrar', [20, 202602]))->assertOk()->assertSee('Recepcionar F1 CSV');
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.f1.csv', [21, 202602]), [
            'fuente' => 'Admisión', 'referencia' => 'ACTA-21', 'fecha_corte' => '2026-11-16',
            'csv' => "codigo_estudiante,dimension,puntaje,escala_min,escala_max,anio_ingreso\nE2026007,MAT,8,0,20,2026",
        ])->assertNotFound();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.f1.csv', [20, 202602]), [
            'fuente' => 'Admisión', 'referencia' => 'ACTA-20', 'fecha_corte' => '2026-11-16',
            'csv' => "codigo_estudiante,dimension,puntaje,escala_min,escala_max,anio_ingreso\nE2026001,MAT,8,0,20,2026",
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.f1.confirmar', [20, 202602, 1001]), [
            'version' => 1,
        ])->assertForbidden();

        // Coordinación (solo rol profesor con ambito en 20/202602) confirma F1, publica F2 y no puede tocar escuela 21 ni período 202601
        $this->actingAs($this->coordinador20)->post(route('seguimiento-estudiante.nivelacion.gestion.f1.confirmar', [21, 202602, 1001]), [
            'version' => 1,
        ])->assertNotFound();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.f1.confirmar', [20, 202602, 1001]), [
            'version' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $auto = app(NivelacionAutomatizacionService::class);
        $progId = $auto->crearPrograma($this->coordinador20, 1004, 20, 202602, [
            'id_dimension' => $this->dimMat, 'nombre' => 'Nivelación Coordinación F2',
            'fecha_inicio' => '2026-11-16', 'fecha_fin' => '2026-12-10', 'meta_eficacia' => 80,
        ]);
        $grupoId = $auto->agregarGrupo(1004, $progId, 'MAT-C1', 102, 10);
        $auto->agregarSesion(1004, $grupoId, '2026-11-18', 'Álgebra');
        $auto->definirCriteriosEvaluacion(1004, $progId, [['nombre' => 'Final', 'peso' => 100]]);
        $this->actingAs($this->coordinador20)->post(route('seguimiento-estudiante.nivelacion.gestion.programas.publicar', [21, 202602, $progId]))
            ->assertNotFound();
        $this->post(route('seguimiento-estudiante.nivelacion.gestion.programas.publicar', [20, 202602, $progId]))
            ->assertRedirect()->assertSessionHasNoErrors();

        // Evaluación inicial (6 -> BAJO, F3 v1 = META_NO_ALCANZADA) + rectificación oficial (16 -> ADECUADO, F3 v2 = META_ALCANZADA)
        // Conserva entrega v1 y el F3 v1 en historial de cierres
        DB::statement("SET TIME ZONE 'America/Lima'");
        $this->actingAs($this->secretaria20)->post(route('seguimiento-estudiante.nivelacion.gestion.programas.resultados', [20, 202602, $progId]), [
            'fuente' => 'Evaluación Oficial', 'referencia' => 'EV-V1', 'observado_en' => '2026-11-20 10:00:00',
            'csv' => "codigo_estudiante,criterio,nota_inicial,nota_final\nE2026001,Final,5,6",
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($this->coordinador20)->post(route('seguimiento-estudiante.nivelacion.gestion.programas.cierre', [20, 202602, $progId]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('seguimiento-estudiante.nivelacion.gestion', [$progId, 'informe']))->assertOk();

        // Alumno ve calificación 6.00 inmediatamente aun con PG en Lima
        $this->actingAs($this->alumno1)->get(route('seguimiento-estudiante.nivelacion.ingreso'))
            ->assertOk()->assertSee('6.00');

        // Secretaría corrige evaluación tras cierre v1
        $this->actingAs($this->secretaria20)->post(route('seguimiento-estudiante.nivelacion.gestion.programas.resultados', [20, 202602, $progId]), [
            'fuente' => 'Rectificación Oficial', 'referencia' => 'EV-V2', 'observado_en' => '2026-11-22 11:00:00',
            'csv' => "codigo_estudiante,criterio,nota_inicial,nota_final\nE2026001,Final,5,16",
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($this->coordinador20)->post(route('seguimiento-estudiante.nivelacion.gestion.programas.cierre', [20, 202602, $progId]))
            ->assertRedirect()->assertSessionHasNoErrors();

        // Verifica entrega v1=6 y v2=16, más historial F3 v1 (0 adecuados, META_NO_ALCANZADA) junto a F3 v2 actual (1 adecuado, META_ALCANZADA)
        $this->assertDatabaseHas(ResultadosYCierreNivelacionService::ENTREGAS, [
            'id_programa' => $progId, 'version' => 1, 'nota_final' => '6.00', 'clasificacion' => 'BAJO', 'referencia' => 'EV-V1',
        ]);
        $this->assertDatabaseHas(ResultadosYCierreNivelacionService::ENTREGAS, [
            'id_programa' => $progId, 'version' => 2, 'nota_final' => '16.00', 'clasificacion' => 'ADECUADO', 'referencia' => 'EV-V2',
        ]);

        $programaFinal = DB::table(NivelacionAutomatizacionService::PROGRAMAS)->where('id_programa', $progId)->sole();
        $this->assertSame(2, (int) $programaFinal->version_cierre);
        $eficaciaActual = json_decode((string) $programaFinal->eficacia_json, true, 512, JSON_THROW_ON_ERROR);
        $historialCierres = json_decode((string) $programaFinal->cierres_historial_json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('META_ALCANZADA', $eficaciaActual['estado']);
        $this->assertSame(1, $eficaciaActual['adecuados']);
        $this->assertCount(1, $historialCierres);
        $this->assertSame(1, $historialCierres[0]['version']);
        $this->assertSame('META_NO_ALCANZADA', $historialCierres[0]['eficacia']['estado']);
        $this->assertSame(0, $historialCierres[0]['eficacia']['adecuados']);

        // También bloquea inscripción voluntaria (404 / ModelNotFoundException) una vez que el programa ya está Finalizado
        $this->assertThrows(
            fn () => $auto->inscribirVoluntario(1004, 1005, $grupoId),
            ModelNotFoundException::class,
        );
    }
}
