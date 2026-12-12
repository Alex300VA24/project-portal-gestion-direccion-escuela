<?php

namespace Tests\Feature\SeguimientoEstudiante;

use App\Models\User;
use App\Modules\Bienestar\Models\CasoBienestar;
use App\Modules\Bienestar\Services\CasoBienestarService;
use App\Modules\SeguimientoEstudiante\Database\Seeders\PermisosSeguimientoSeeder;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\DerivacionBienestarService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\SeguimientoIndividualService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CreatesPrematriculaAcademicData;
use Tests\TestCase;

final class C0AutorizacionF6YSeguimientoTest extends TestCase
{
    use CreatesPrematriculaAcademicData;
    use DatabaseTransactions;

    private User $director20;

    private User $director21;

    private User $tutor1;

    private User $tutor2;

    private User $alumno1;

    private int $atencion1001;

    private int $atencion1005;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(Carbon::parse('2026-11-16 10:00', 'America/Lima'));
        $this->createPrematriculaAcademicData();
        $this->seed(PermisosSeguimientoSeeder::class);

        $escBase = (array) DB::table('core.escuela_profesional')->where('id_escuela', 20)->first();
        DB::table('core.escuela_profesional')->insert(array_replace($escBase, [
            'id_escuela' => 21, 'codigo' => 'ESC21', 'nombre' => 'Escuela 21',
        ]));

        $perBase = (array) DB::table('core.periodo_academico')->where('id_periodo', 202602)->first();
        DB::table('core.periodo_academico')->insert(array_replace($perBase, [
            'id_periodo' => 202601, 'codigo' => '2026-I', 'tipo' => 'I',
            'fecha_inicio' => '2026-03-01', 'fecha_fin' => '2026-07-31', 'estado' => 'Cerrado',
        ]));

        $personaBase = (array) DB::table('core.persona')->where('id_persona', 1001)->first();
        DB::table('core.persona')->insert([
            array_replace($personaBase, ['id_persona' => 1003, 'numero_documento' => '70001003', 'nombres' => 'Director 20']),
            array_replace($personaBase, ['id_persona' => 1004, 'numero_documento' => '70001004', 'nombres' => 'Tutor Dos']),
            array_replace($personaBase, ['id_persona' => 1005, 'numero_documento' => '70001005', 'nombres' => 'Alumno Dos']),
            array_replace($personaBase, ['id_persona' => 1006, 'numero_documento' => '70001006', 'nombres' => 'Director 21']),
            array_replace($personaBase, ['id_persona' => 1007, 'numero_documento' => '70001007', 'nombres' => 'Alumno Esc 21']),
        ]);
        DB::table('seguridad.usuario')->insert([
            ['id_usuario' => 803, 'id_persona' => 1003, 'correo_institucional' => 'dir20@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 804, 'id_persona' => 1004, 'correo_institucional' => 'tutor2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 805, 'id_persona' => 1005, 'correo_institucional' => 'alumno2@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 806, 'id_persona' => 1006, 'correo_institucional' => 'dir21@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
            ['id_usuario' => 807, 'id_persona' => 1007, 'correo_institucional' => 'alumno21@example.test', 'contrasena_hash' => 'hash', 'estado' => 'Activo'],
        ]);

        $estBase = (array) DB::table('core.estudiante')->where('id_estudiante', 1001)->first();
        DB::table('core.estudiante')->insert([
            array_replace($estBase, ['id_estudiante' => 1005, 'id_persona' => 1005, 'codigo_universitario' => 'E2026005']),
            array_replace($estBase, ['id_estudiante' => 1006, 'id_persona' => 1007, 'id_escuela' => 21, 'codigo_universitario' => 'E2026006']),
        ]);

        DB::table('core.docente')->insert([
            ['id_docente' => 101, 'id_persona' => 1002, 'id_departamento' => 30, 'codigo_docente' => 'D101', 'estado' => 'Activo'],
            ['id_docente' => 102, 'id_persona' => 1004, 'id_departamento' => 30, 'codigo_docente' => 'D102', 'estado' => 'Activo'],
        ]);

        $this->director20 = User::factory()->create(['email' => 'dir20@example.test']);
        $this->director20->assignRole('director_escuela');
        $this->director21 = User::factory()->create(['email' => 'dir21@example.test']);
        $this->director21->assignRole('director_escuela');
        $this->tutor1 = User::factory()->create(['email' => 'tutor1@example.test']);
        $this->tutor1->assignRole('profesor');
        $this->tutor2 = User::factory()->create(['email' => 'tutor2@example.test']);
        $this->tutor2->assignRole('profesor');
        $this->alumno1 = User::factory()->create(['email' => 'alumno1@example.test']);
        $this->alumno1->assignRole('alumno');

        DB::table('seguimiento_estudiante.identidad_cuenta')->insert([
            ['id_usuario' => $this->alumno1->id, 'id_persona' => 1001],
            ['id_usuario' => $this->tutor1->id, 'id_persona' => 1002],
            ['id_usuario' => $this->director20->id, 'id_persona' => 1003],
            ['id_usuario' => $this->tutor2->id, 'id_persona' => 1004],
            ['id_usuario' => $this->director21->id, 'id_persona' => 1006],
        ]);
        DB::table('seguimiento_estudiante.coordinacion_ambito')->insert([
            ['id_persona' => 1003, 'id_escuela' => 20, 'id_periodo' => 202602],
            ['id_persona' => 1006, 'id_escuela' => 21, 'id_periodo' => 202602],
        ]);
        DB::table('seguimiento_estudiante.tutor_habilitado')->insert([
            ['id_docente' => 101, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 5],
            ['id_docente' => 102, 'id_escuela' => 20, 'id_periodo' => 202602, 'capacidad' => 5],
        ]);

        $asig1 = DB::table('seguimiento_estudiante.tutor_asignacion')->insertGetId([
            'id_docente' => 101, 'id_estudiante' => 1001, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-11-01',
        ], 'id_asignacion');
        $asig2 = DB::table('seguimiento_estudiante.tutor_asignacion')->insertGetId([
            'id_docente' => 102, 'id_estudiante' => 1005, 'id_periodo' => 202602, 'fecha_asignacion' => '2026-11-01',
        ], 'id_asignacion');

        $tipo = DB::table('seguimiento_estudiante.tipo_atencion')->insertGetId(['nombre' => 'Tutoría'], 'id_tipo_atencion');
        $sol1 = DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202602, 'tipo' => 'Tutoria', 'asunto' => 'S1', 'estado' => 'Atendida',
        ], 'id_solicitud');
        $sol2 = DB::table('seguimiento_estudiante.solicitud_estudiante')->insertGetId([
            'id_estudiante' => 1005, 'id_periodo' => 202602, 'tipo' => 'Tutoria', 'asunto' => 'S2', 'estado' => 'Atendida',
        ], 'id_solicitud');

        $this->atencion1001 = (int) DB::table('seguimiento_estudiante.atencion')->insertGetId([
            'id_asignacion' => $asig1, 'id_tipo_atencion' => $tipo, 'id_solicitud' => $sol1,
            'fecha_hora' => '2026-11-15T09:00:00-05:00', 'duracion_minutos' => 30,
        ], 'id_atencion');
        $this->atencion1005 = (int) DB::table('seguimiento_estudiante.atencion')->insertGetId([
            'id_asignacion' => $asig2, 'id_tipo_atencion' => $tipo, 'id_solicitud' => $sol2,
            'fecha_hora' => '2026-11-15T11:00:00-05:00', 'duracion_minutos' => 30,
        ], 'id_atencion');
    }

    public function test_autorizacion_estricta_por_registro_escuela_periodo_y_relacion_tutorial(): void
    {
        // Tutor 1 abre seguimiento y deriva F6-A en su tutorado 1001
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.seguimientos.abrir', 1001), [
            'id_periodo' => 202602, 'objetivo' => 'Mejorar rendimiento parcial', 'id_atencion' => $this->atencion1001,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $seg1001 = (int) DB::table(SeguimientoIndividualService::TABLA)->where('id_estudiante', 1001)->value('id');

        // Tutor 2 abre seguimiento y deriva F6-A en su tutorado 1005
        $this->actingAs($this->tutor2)->post(route('seguimiento-estudiante.seguimientos.abrir', 1005), [
            'id_periodo' => 202602, 'objetivo' => 'Controlar inasistencias', 'id_atencion' => $this->atencion1005,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $seg1005 = (int) DB::table(SeguimientoIndividualService::TABLA)->where('id_estudiante', 1005)->value('id');

        $clave1005 = (string) Str::uuid();
        $this->actingAs($this->tutor2)->post(route('seguimiento-estudiante.derivaciones.remitir', 1005), [
            'id_atencion' => $this->atencion1005, 'clave_envio' => $clave1005,
            'area_destino' => 'Psicopedagogía', 'motivo' => 'Desmotivación', 'resumen_academico' => 'Dos cursos en riesgo.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $der1005 = (int) DB::table(DerivacionBienestarService::TABLA)->where('clave_envio', $clave1005)->value('id');

        $avisosAntes = DB::table('seguimiento_estudiante.tutoria_aviso')->count();

        // Director de Escuela (Coordinador, no tutor activo) y Tutor 1 intentando operar sobre registro ajeno o cruzado -> rechazados sin alterar estado ni avisos
        $this->actingAs($this->director20)->post(route('seguimiento-estudiante.seguimientos.revision', [1001, $seg1001]), [
            'objetivo' => 'Cambio no autorizado', 'observacion' => 'Director no debe modificar seguimiento',
        ])->assertForbidden();
        $this->actingAs($this->director20)->post(route('seguimiento-estudiante.derivaciones.remitir', 1001), [
            'id_atencion' => $this->atencion1001, 'clave_envio' => (string) Str::uuid(),
            'area_destino' => 'Servicio Social', 'motivo' => 'Intento director', 'resumen_academico' => 'No autorizado.',
        ])->assertForbidden();

        // Tutor 1 usando id_atencion/seguimiento/derivación de otro estudiante (1005) bajo la URL de su propio tutorado (1001) -> 404
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.seguimientos.abrir', 1001), [
            'id_periodo' => 202602, 'objetivo' => 'Cruce de atención', 'id_atencion' => $this->atencion1005,
        ])->assertNotFound();
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.seguimientos.revision', [1001, $seg1005]), [
            'objetivo' => 'Cruce IDOR', 'observacion' => 'No debe tocar seguimiento de 1005',
        ])->assertNotFound();
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.derivaciones.remitir', 1001), [
            'id_atencion' => $this->atencion1005, 'clave_envio' => (string) Str::uuid(),
            'area_destino' => 'Psicopedagogía', 'motivo' => 'IDOR F6-A', 'resumen_academico' => 'Cruce de atención.',
        ])->assertNotFound();
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.derivaciones.contrarreferencia', [1001, $der1005]), [
            'fecha_contrarreferencia' => '2026-11-16', 'recomendaciones' => 'IDOR F6-B',
        ])->assertNotFound();
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.derivaciones.cerrar', [1001, $der1005]), [
            'motivo_cierre' => 'IDOR cierre F6',
        ])->assertNotFound();

        // Director de otra escuela (21) intentando acceder a 1001 -> 404
        $this->actingAs($this->director21)->post(route('seguimiento-estudiante.seguimientos.cerrar', [1001, $seg1001]), [
            'motivo' => 'Otra escuela',
        ])->assertNotFound();

        // Estudiante intentando cerrar seguimiento propio -> 403
        $this->actingAs($this->alumno1)->post(route('seguimiento-estudiante.seguimientos.cerrar', [1001, $seg1001]), [
            'motivo' => 'Auto cierre',
        ])->assertForbidden();

        // Período cerrado (202601) rechazado incluso para tutor activo en 202602 -> 403
        $segCerrado = (int) DB::table(SeguimientoIndividualService::TABLA)->insertGetId([
            'id_estudiante' => 1001, 'id_periodo' => 202601, 'objetivo' => 'Periodo cerrado', 'creado_por' => $this->tutor1->id,
        ]);
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.seguimientos.revision', [1001, $segCerrado]), [
            'objetivo' => 'Reabrir pasado', 'observacion' => 'No permitido en período cerrado',
        ])->assertForbidden();

        // Estado previo e historial intactos + cero avisos generados
        $this->assertDatabaseHas(SeguimientoIndividualService::TABLA, ['id' => $seg1005, 'objetivo' => 'Controlar inasistencias', 'estado' => 'Abierto']);
        $this->assertDatabaseHas(DerivacionBienestarService::TABLA, ['id' => $der1005, 'estado' => 'Remitida', 'recomendaciones' => null]);
        $this->assertSame($avisosAntes, DB::table('seguimiento_estudiante.tutoria_aviso')->count());
    }

    public function test_reasignacion_revoca_tutor_anterior_y_habilita_sincronizacion_bienestar_y_trazabilidad(): void
    {
        $clave1 = (string) Str::uuid();
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.derivaciones.remitir', 1001), [
            'id_atencion' => $this->atencion1001, 'clave_envio' => $clave1,
            'area_destino' => 'Psicopedagogía', 'motivo' => 'Estrés evaluativo', 'resumen_academico' => 'Requiere orientación.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $der1 = DB::table(DerivacionBienestarService::TABLA)->where('clave_envio', $clave1)->sole();

        // Tutor 1 abre seguimiento y luego se reasigna el estudiante 1001 al Tutor 2
        $this->post(route('seguimiento-estudiante.seguimientos.abrir', 1001), [
            'id_periodo' => 202602, 'objetivo' => 'Seguimiento continuo', 'id_atencion' => $this->atencion1001,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $segId = (int) DB::table(SeguimientoIndividualService::TABLA)->where('id_estudiante', 1001)->value('id');
        $asigActual = (int) DB::table('seguimiento_estudiante.tutor_asignacion')->where('id_estudiante', 1001)->where('estado', 'Activa')->value('id_asignacion');

        app(AsignacionTutoriaService::class)->asignar(1003, $this->director20->id, 20, 202602, [
            'id_estudiante' => 1001, 'id_docente' => 102, 'id_asignacion' => $asigActual, 'motivo' => 'Reasignación operativa',
        ]);

        // Tutor 1 (ex tutor) ya no puede operar el expediente/seguimiento ni cerrar o contrarreferir F6
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.seguimientos.revision', [1001, $segId]), [
            'objetivo' => 'Post reasignación', 'observacion' => 'Tutor previo bloqueado',
        ])->assertNotFound();
        $this->actingAs($this->tutor1)->post(route('seguimiento-estudiante.derivaciones.cerrar', [1001, $der1->id]), [
            'motivo_cierre' => 'Intento post reasignación',
        ])->assertNotFound();

        $this->assertThrows(
            fn () => app(SeguimientoIndividualService::class)->agregarRevision(
                $this->tutor1, 1002, 1001, $segId, 'Directo ex tutor', 'Debe fallar en capa de servicio'
            ),
            AuthorizationException::class,
        );
        $this->assertThrows(
            fn () => app(DerivacionBienestarService::class)->cerrarSinRespuesta(
                $this->tutor1, 1002, 1001, (int) $der1->id, 'Cierre directo ex tutor'
            ),
            AuthorizationException::class,
        );

        // Bienestar cierra el caso con recomendación académica no clínica -> Tutor 2 (tutor vigente) sincroniza F6-B
        $caso = CasoBienestar::findOrFail($der1->id_caso_bienestar);
        app(CasoBienestarService::class)->cerrar($caso, 'Asistió a consejería psicopedagógica; reforzar técnica de estudio.', 803);

        $this->actingAs($this->tutor2)->post(route('seguimiento-estudiante.derivaciones.sincronizar', [1001, $der1->id]))
            ->assertRedirect()->assertSessionHasNoErrors();

        $actualizada = DB::table(DerivacionBienestarService::TABLA)->where('id', $der1->id)->sole();
        $this->assertSame('Contrarreferida', $actualizada->estado);
        $this->assertSame('BIENESTAR', $actualizada->origen_respuesta);
        $this->assertSame(803, (int) $actualizada->emisor_bienestar_usuario_id);
        $this->assertSame($this->tutor2->id, (int) $actualizada->contrarreferencia_registrada_por);
        $this->assertNotNull($actualizada->contrarreferencia_registrada_en);
        $this->assertStringContainsString('reforzar técnica de estudio', $actualizada->recomendaciones);

        // Segunda sincronización es idempotente y no duplica avisos a Coordinación
        $avisosLuego = DB::table('seguimiento_estudiante.tutoria_aviso')->count();
        $this->actingAs($this->tutor2)->post(route('seguimiento-estudiante.derivaciones.sincronizar', [1001, $der1->id]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($avisosLuego, DB::table('seguimiento_estudiante.tutoria_aviso')->count());

        // Cierre sin respuesta por Tutor 2 deja actor y fecha trazados
        $clave2 = (string) Str::uuid();
        DB::table(DerivacionBienestarService::TABLA)->insert([
            'clave_envio' => $clave2, 'id_atencion' => $this->atencion1001, 'id_estudiante' => 1001,
            'id_escuela' => 20, 'id_periodo' => 202602, 'id_caso_bienestar' => null,
            'area_destino' => 'Servicio Social', 'motivo' => 'Evaluación', 'resumen_academico' => 'Resumen.',
            'fecha_remision' => '2026-11-10T09:00:00-05:00', 'fecha_limite' => '2026-11-14',
            'estado' => 'Vencida', 'registrado_por' => $this->tutor1->id,
        ]);
        $der2 = DB::table(DerivacionBienestarService::TABLA)->where('clave_envio', $clave2)->sole();

        $this->actingAs($this->tutor2)->post(route('seguimiento-estudiante.derivaciones.cerrar', [1001, $der2->id]), [
            'motivo_cierre' => 'Alumno no acudió dentro del plazo vigente',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $cerrada = DB::table(DerivacionBienestarService::TABLA)->where('id', $der2->id)->sole();
        $this->assertSame('Cerrada sin respuesta', $cerrada->estado);
        $this->assertSame('MANUAL', $cerrada->origen_respuesta);
        $this->assertSame($this->tutor2->id, (int) $cerrada->cerrado_por);
        $this->assertNotNull($cerrada->cerrado_en);
    }
}
