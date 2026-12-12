<?php

namespace Tests\Feature\GestionHorarios;

use App\Modules\GestionHorarios\Livewire\DisponibilidadSemanal;
use App\Modules\GestionHorarios\Livewire\DocentesPorSede;
use App\Modules\GestionHorarios\Services\IdentidadDocentePortal;
use App\Modules\GestionHorarios\Services\MotorSedes;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\GestionHorarios\SedesFixture;
use Tests\TestCase;

final class PlanificacionSedesPostgresTest extends TestCase
{
    private array $f;

    protected function setUp(): void
    {
        parent::setUp();
        if (! str_starts_with((string) getenv('DB_DATABASE'), 'horarios_sedes_test_')) {
            $this->markTestSkipped('Requiere una base PostgreSQL nueva con prefijo horarios_sedes_test_.');
        }
        DB::beginTransaction();
        $this->f = SedesFixture::crear();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        if (isset($this->f)) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function servicio(): PlanificacionSedes
    {
        return new PlanificacionSedes(DB::connection());
    }

    private function preparar(): array
    {
        $f = $this->f;
        $p = $f['periodos'][0];
        $d = $f['docente'];
        $u = $f['usuarios']['secretaria'];
        $this->servicio()->guardarCalendario($u, $p, ['LUNES', 'MARTES', 'MIERCOLES'], '13:00', '14:00');
        $this->servicio()->habilitar($u, $p, [$d], true, [$d => 0]);
        $trujillo = [$f['bloques'][$p][7].':MARTES', $f['bloques'][$p][8].':MARTES', $f['bloques'][$p][7].':LUNES'];
        $valle = [$f['bloques'][$p][9].':LUNES', $f['bloques'][$p][10].':LUNES'];
        $this->servicio()->guardar($f['usuarios']['profesor'], $p, $d, 1, 'LUNES', $trujillo, $valle);

        return [$p, $d, $u];
    }

    public function test_habilitacion_y_disponibilidad_persisten_por_periodo_sin_duplicar_docentes(): void
    {
        [$p, $d, $u] = $this->preparar();
        $guardado = (new PlanificacionSedes(DB::connection()))->leer($u, $p, $d);
        self::assertTrue($guardado['habilitado']);
        self::assertSame('LUNES', $guardado['dia']);
        self::assertCount(2, $guardado['valle']);
        self::assertFalse($this->servicio()->leer($u, $this->f['periodos'][1], $d)['habilitado']);
        $entrada = (new MotorSedes(DB::connection()))->entrada($p);
        self::assertCount(1, $entrada['docentes']);
        self::assertSame($d, (new IdentidadDocentePortal)->docenteId($this->f['usuarios']['profesor']));
        self::assertNotContains(['dia' => 'LUNES', 'inicio' => 7, 'fin' => 8], $entrada['disponibilidades'][0]['franjas']);
        self::assertContains(['dia' => 'LUNES', 'inicio' => 9, 'fin' => 10], $entrada['disponibilidades'][0]['franjas']);
    }

    public function test_editor_bloquea_trujillo_y_oculta_valle_a_no_habilitados(): void
    {
        [$p, $d, $u] = $this->preparar();
        Livewire::actingAs($this->f['usuarios']['profesor'])->test(DisponibilidadSemanal::class, ['periodo' => $p])
            ->assertSee('Día de clases en Valle Jequetepeque')->assertSee('Bloqueado por sede')
            ->set('dia', 'MIERCOLES')->assertSet('valle', [])->call('guardar')->assertHasNoErrors();
        self::assertSame('MIERCOLES', $this->servicio()->leer($u, $p, $d)['dia']);
        $this->servicio()->habilitar($u, $p, [$d], false, [$d => 3]);
        Livewire::actingAs($this->f['usuarios']['profesor'])->test(DisponibilidadSemanal::class, ['periodo' => $p])
            ->assertDontSee('Día de clases en Valle Jequetepeque')->assertDontSee('Disponibilidad en Valle Jequetepeque');
    }

    public function test_disponibilidad_historica_de_cien_minutos_sin_calendario_del_motor(): void
    {
        $p = $this->f['periodos'][0];
        $d = $this->f['docente'];
        $u = $this->f['usuarios']['secretaria'];
        $bloque = $this->f['bloques'][$p][7];
        DB::table('gestion_horarios.bloque_horario')->where('id_bloque', $bloque)->update(['hora_inicio' => '06:00', 'hora_fin' => '07:40']);
        $declaracion = DB::table('gestion_horarios.declaracion_disponibilidad')->insertGetId([
            'id_periodo' => $p, 'id_docente' => $d, 'estado' => 'PRESENTADA', 'tratamiento_regular' => 'ESTRICTA', 'presentado_en' => now(),
        ], 'id_declaracion');
        $registro = DB::table('gestion_horarios.disponibilidad_docente')->insertGetId([
            'id_periodo' => $p, 'id_docente' => $d, 'id_declaracion' => $declaracion, 'id_bloque' => $bloque, 'dia_semana' => 'LUNES',
        ], 'id_disponibilidad');
        self::assertNull($this->servicio()->calendario($p));
        $clave = $bloque.':LUNES';
        Livewire::actingAs($this->f['usuarios']['profesor'])->test(DisponibilidadSemanal::class, ['periodo' => $p])
            ->assertSee('06:00–07:40')->assertSet('trujillo', [$clave])
            ->assertDontSee('Secretaría debe configurar los días académicos')
            ->set('trujillo', [$clave, $bloque.':MARTES'])->call('guardar')->assertHasNoErrors();
        self::assertTrue(DB::table('gestion_horarios.disponibilidad_docente')->where('id_disponibilidad', $registro)->exists());
        self::assertEqualsCanonicalizing([$clave, $bloque.':MARTES'], $this->servicio()->leer($u, $p, $d)['trujillo']);
        self::assertNull($this->servicio()->calendario($p));
        $this->servicio()->habilitar($u, $p, [$d], true, [$d => 1]);
        Livewire::actingAs($this->f['usuarios']['profesor'])->test(DisponibilidadSemanal::class, ['periodo' => $p])
            ->set('dia', 'LUNES')->assertSee('Bloqueado por sede')
            ->set('valle', [$clave])->set('trujillo', [$bloque.':MARTES'])->call('guardar')->assertHasNoErrors();
        $guardado = $this->servicio()->leer($u, $p, $d);
        self::assertSame('LUNES', $guardado['dia']);
        self::assertSame([$clave], $guardado['valle']);
        self::assertContains($clave, $guardado['trujillo']);
        self::assertNull($this->servicio()->calendario($p));
    }

    public function test_disponibilidad_requiere_asignacion_vigente_y_conserva_franjas(): void
    {
        [$p, $d, $u] = $this->preparar();
        $profesor = $this->f['usuarios']['profesor'];
        $antes = $this->servicio()->leer($u, $p, $d);
        $ids = DB::table('gestion_horarios.asignacion_docente')->where('id_docente', $d)
            ->whereIn('id_actividad', array_values($this->f['actividades']))->pluck('id_asignacion');
        DB::table('gestion_horarios.asignacion_docente')->whereIn('id_asignacion', $ids)->update(['estado' => 'RECHAZADA']);
        Livewire::actingAs($profesor)->test(DisponibilidadSemanal::class, ['periodo' => $p])
            ->assertSee('Sin cursos asignados')->assertDontSee('Guardar cambios')
            ->call('guardar')->assertHasErrors(['configuracion']);
        Livewire::actingAs($u)->test(DisponibilidadSemanal::class, ['periodo' => $p, 'docente' => $d])
            ->assertSee('Sin cursos asignados')->call('guardar')->assertHasErrors(['configuracion']);
        self::assertSame($antes, $this->servicio()->leer($u, $p, $d));
        DB::table('gestion_horarios.asignacion_docente')->whereIn('id_asignacion', $ids)->update(['estado' => 'CONFIRMADA']);
        Livewire::actingAs($profesor)->test(DisponibilidadSemanal::class, ['periodo' => $p])
            ->assertSee('Guardar cambios')->assertSet('trujillo', $antes['trujillo']);
    }

    public function test_cambio_con_version_obsoleta_es_rechazado(): void
    {
        [$p, $d, $u] = $this->preparar();
        $this->expectException(ValidationException::class);
        $this->servicio()->guardar($u, $p, $d, 0, 'MARTES', [], []);
    }

    public function test_no_puede_elegir_un_dia_fuera_del_calendario(): void
    {
        [$p, $d, $u] = $this->preparar();
        $this->expectException(ValidationException::class);
        $this->servicio()->guardar($u, $p, $d, 2, 'SABADO', [], []);
    }

    public function test_no_habilitado_no_puede_forzar_dia_o_intervalos_valle(): void
    {
        [$p, $d, $u] = $this->preparar();
        $this->servicio()->habilitar($u, $p, [$d], false, [$d => 2]);
        $this->expectException(ValidationException::class);
        $this->servicio()->guardar($this->f['usuarios']['profesor'], $p, $d, 3, 'LUNES', [], []);
    }

    public function test_secretaria_accede_sin_pantalla_de_adscripcion_y_alumno_es_rechazado(): void
    {
        $this->actingAs($this->f['usuarios']['secretaria'])->get(route('gestion-horarios.index'))->assertOk()->assertDontSee('adscripción institucional');
        Livewire::actingAs($this->f['usuarios']['secretaria'])->test(DocentesPorSede::class)->set('periodo', (string) $this->f['periodos'][0])->assertSee('Docente Prueba Sedes');
        $this->actingAs($this->f['usuarios']['alumno'])->get(route('gestion-horarios.disponibilidad-docente'))->assertForbidden();
    }

    public function test_python_real_valida_y_genera_con_disponibilidad_de_postgresql(): void
    {
        $python = getenv('HORARIOS_PYTHON');
        if (! $python || ! is_file($python)) {
            $this->markTestSkipped('Configure HORARIOS_PYTHON con OR-Tools instalado.');
        }
        [$p] = $this->preparar();
        config(['gestion_horarios_integracion.python' => $python]);
        $motor = new MotorSedes(DB::connection());
        $entrada = $motor->entrada($p);
        $pre = $motor->invocar($entrada + ['operacion' => 'COMPROBAR_PREPARACION']);
        self::assertSame(0, $pre['bloqueadas'], json_encode($pre));
        $r = $motor->invocar($entrada + ['operacion' => 'GENERAR_HORARIO', 'tiempo_limite' => 3]);
        self::assertContains($r['estado'], ['OPTIMAL', 'FEASIBLE'], json_encode($r));
        self::assertTrue($r['validacion_operativa']['valida']);
        $porActividad = array_column($r['sesiones'], null, 'actividad_id');
        self::assertSame('LUNES', $porActividad[$this->f['actividades']['VALLE_JEQUETEPEQUE']]['dia']);
        self::assertNotSame('LUNES', $porActividad[$this->f['actividades']['TRUJILLO']]['dia']);
    }

    public function test_asignacion_masiva_es_idempotente_y_mantiene_una_identidad_docente(): void
    {
        [$p, $d, $u] = $this->preparar();
        (new MotorSedes(DB::connection()))->asignarDocente($u, $p, array_values($this->f['secciones']), $d, ['TEORIA']);
        self::assertSame(2, DB::table('gestion_horarios.asignacion_docente')->whereIn('id_actividad', array_values($this->f['actividades']))->where('estado', 'CONFIRMADA')->count());
        self::assertSame(1, DB::table('gestion_horarios.asignacion_docente')->whereIn('id_actividad', array_values($this->f['actividades']))->distinct()->count('id_docente'));
        $this->servicio()->habilitar($u, $p, [$d], false, [$d => 2]);
        $this->expectException(ValidationException::class);
        (new MotorSedes(DB::connection()))->asignarDocente($u, $p, array_values($this->f['secciones']), $d, ['TEORIA']);
    }

    public function test_habilitar_y_deshabilitar_varios_docentes_en_una_operacion(): void
    {
        $p = $this->f['periodos'][0];
        $d = $this->f['docente'];
        $u = $this->f['usuarios']['secretaria'];
        $persona = DB::table('core.persona')->insertGetId(['tipo_documento' => 'PRUEBA', 'numero_documento' => 'SEGUNDO-'.$d, 'nombres' => 'Segundo', 'apellido_paterno' => 'Docente de prueba'], 'id_persona');
        $otro = DB::table('core.docente')->insertGetId(['id_persona' => $persona, 'id_departamento' => DB::table('core.docente')->where('id_docente', $d)->value('id_departamento'), 'codigo_docente' => 'SEGUNDO-'.$d, 'estado' => 'ACTIVO'], 'id_docente');
        $this->servicio()->habilitar($u, $p, [$d, $otro], true, [$d => 0, $otro => 0]);
        foreach ([$d, $otro] as $id) {
            self::assertTrue($this->servicio()->leer($u, $p, $id)['habilitado']);
            self::assertSame('', $this->servicio()->leer($u, $p, $id)['dia']);
        }
        $this->servicio()->habilitar($u, $p, [$d, $otro], false, [$d => 1, $otro => 1]);
        foreach ([$d, $otro] as $id) {
            self::assertFalse($this->servicio()->leer($u, $p, $id)['habilitado']);
        }
    }

    public function test_calendario_no_puede_retirar_el_dia_ya_elegido(): void
    {
        [$p, , $u] = $this->preparar();
        $this->expectException(ValidationException::class);
        $this->servicio()->guardarCalendario($u, $p, ['MARTES', 'MIERCOLES'], '13:00', '14:00');
    }

    public function test_ausencia_del_interprete_informa_error_sin_crear_propuesta(): void
    {
        [$p] = $this->preparar();
        config(['gestion_horarios_integracion.python' => sys_get_temp_dir().'/horarios-interprete-inexistente-'.uniqid().'.exe']);
        $motor = new MotorSedes(DB::connection());
        $this->expectException(ValidationException::class);
        $motor->invocar($motor->entrada($p) + ['operacion' => 'COMPROBAR_PREPARACION']);
    }

    public function test_laboratorio_de_45_estudiantes_y_aforo_20_genera_tres_grupos_de_15(): void
    {
        [$p] = $this->preparar();
        $s = $this->f['secciones']['TRUJILLO'];
        $cursoPlan = DB::table('core.seccion')->where('id_seccion', $s)->value('id_curso_plan');
        $curso = DB::table('core.curso_plan')->where('id_curso_plan', $cursoPlan)->value('id_curso');
        DB::table('core.seccion')->where('id_seccion', $s)->update(['capacidad' => 63]);
        DB::table('gestion_horarios.seccion_sede')->where('id_seccion', $s)->update(['poblacion_estimada' => 45]);
        DB::table('core.curso')->where('id_curso', $curso)->update(['horas_teoria' => 0, 'horas_laboratorio' => 2]);
        DB::table('gestion_horarios.actividad_academica')->where('id_actividad', $this->f['actividades']['TRUJILLO'])->update(['tipo_actividad' => 'LABORATORIO']);
        $room = DB::table('core.ambiente')->insertGetId(['codigo' => 'LAB-PRUEBA-'.$s, 'nombre' => 'Laboratorio de prueba', 'tipo' => 'LABORATORIO', 'capacidad' => 20, 'estado' => 'ACTIVO'], 'id_ambiente');
        DB::table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $room, 'sede' => 'TRUJILLO']);
        $entrada = (new MotorSedes(DB::connection()))->entrada($p);
        $labs = array_values(array_filter($entrada['actividades'], fn ($a) => $a['tipo'] === 'LAB'));
        self::assertCount(3, $labs);
        self::assertSame([15, 15, 15], array_column($labs, 'poblacion_estimada'));
        self::assertSame([2, 2, 2], array_column($labs, 'horas'));
        self::assertSame([[], [], []], array_column($labs, 'estudiantes'));
    }
}
