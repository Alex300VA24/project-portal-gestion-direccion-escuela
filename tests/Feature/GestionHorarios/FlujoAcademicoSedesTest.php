<?php

namespace Tests\Feature\GestionHorarios;

use App\Modules\GestionHorarios\Livewire\DocentesPorSede;
use App\Modules\GestionHorarios\Livewire\GestionAcademica;
use App\Modules\GestionHorarios\Services\ExportacionHorarios;
use App\Modules\GestionHorarios\Services\MotorSedes;
use App\Modules\GestionHorarios\Services\PlanificacionSedes;
use App\Modules\GestionHorarios\Services\PrepararOfertaSedes;
use App\Modules\GestionHorarios\Services\PresentacionPropuesta;
use App\Modules\GestionHorarios\Services\PropuestasHorarios;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\GestionHorarios\SedesFixture;
use Tests\TestCase;

final class FlujoAcademicoSedesTest extends TestCase
{
    private array $f;

    protected function setUp(): void
    {
        parent::setUp();
        if (! str_starts_with((string) getenv('DB_DATABASE'), 'horarios_sedes_test_')) {
            $this->markTestSkipped('Requiere PostgreSQL aislado horarios_sedes_test_.');
        }
        DB::beginTransaction();
        $this->f = SedesFixture::crear();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        if (isset($this->f)) {
            DB::rollBack();
        } parent::tearDown();
    }

    private function preparar(): array
    {
        $p = $this->f['periodos'][0];
        $d = $this->f['docente'];
        $u = $this->f['usuarios']['secretaria'];
        $s = new PlanificacionSedes(DB::connection());
        $s->guardarCalendario($u, $p, ['LUNES', 'MARTES', 'MIERCOLES'], '13:00', '14:00');
        $s->habilitar($u, $p, [$d], true, [$d => 0]);
        $s->guardar($u, $p, $d, 1, 'LUNES', array_map(fn ($h) => $this->f['bloques'][$p][$h].':MARTES', range(7, 12)), array_map(fn ($h) => $this->f['bloques'][$p][$h].':LUNES', range(7, 12)));
        $curso = (int) DB::table('core.seccion')->where('id_seccion', $this->f['secciones']['TRUJILLO'])->value('id_curso_plan');
        $oferta = new PrepararOfertaSedes(DB::connection());
        foreach (['TRUJILLO', 'VALLE_JEQUETEPEQUE'] as $sede) {
            $oferta->guardar($u, $p, $sede, [$curso => ['demanda' => 24, 'vacantes' => 24, 'capacidad' => 20]]);
            $oferta->dimensionar($u, $p, $sede, [$curso]);
        }
        $ids = DB::table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('s.id_periodo', $p)->pluck('a.id')->all();
        $oferta->asignar($u, $p, $ids, $d);

        return [$p, $u, $curso];
    }

    public function test_oferta_manual_crea_secciones_a_b_independientes_y_equilibradas(): void
    {
        [$p,$u,$curso] = $this->preparar();
        $secs = DB::table('gestion_horarios.seccion_planificada')->where('id_periodo', $p)->get();
        self::assertCount(4, $secs);
        self::assertCount(4, $secs->pluck('id')->unique());
        foreach (['TRUJILLO', 'VALLE_JEQUETEPEQUE'] as $sede) {
            self::assertSame(['A', 'B'], $secs->where('sede', $sede)->pluck('codigo')->sort()->values()->all());
            self::assertSame([12, 12], $secs->where('sede', $sede)->pluck('poblacion')->values()->all());
        }
        self::assertSame('AA', PrepararOfertaSedes::codigo(26));
        Livewire::actingAs($u)->test(GestionAcademica::class)->set('plan', (string) $this->f['plan'])->set('periodo', (string) $p)->assertSee('Demanda académica')->call('cargarVacantes')->assertSet('filas.'.$curso.'.demanda', 24);
    }

    public function test_guardado_diferido_demanda_aislado_por_sede_y_sin_importacion_directa(): void
    {
        $p = $this->f['periodos'][0];
        $u = $this->f['usuarios']['secretaria'];
        $curso = (int) DB::table('core.seccion')->where('id_seccion', $this->f['secciones']['TRUJILLO'])->value('id_curso_plan');
        $componente = Livewire::actingAs($u)->test(GestionAcademica::class)
            ->set('plan', (string) $this->f['plan'])->set('periodo', (string) $p)
            ->call('guardarBorradorDemanda', [$curso.'.demanda' => '18'])->assertHasNoErrors()->assertSee('Demanda guardada.');
        $clave = ['id_periodo' => $p, 'id_curso_plan' => $curso, 'tipo' => 'REGULAR'];
        self::assertSame(18, (int) DB::table('gestion_horarios.vacante_sede')->where($clave)->where('sede', 'TRUJILLO')->value('demanda'));
        $componente->set('sede', 'VALLE_JEQUETEPEQUE')->call('guardarBorradorDemanda', [$curso.'.demanda' => '9'])->assertHasNoErrors();
        self::assertSame(9, (int) DB::table('gestion_horarios.vacante_sede')->where($clave)->where('sede', 'VALLE_JEQUETEPEQUE')->value('demanda'));
        self::assertSame(18, (int) DB::table('gestion_horarios.vacante_sede')->where($clave)->where('sede', 'TRUJILLO')->value('demanda'));
        $componente->set('filas', $componente->get('filas'))->assertHasNoErrors();
        $componente->assertDontSee('Importar demanda de Prematrícula');
    }

    public function test_demanda_no_consulta_propuestas_ni_actividades_al_renderizar(): void
    {
        $p = $this->f['periodos'][0];
        $u = $this->f['usuarios']['secretaria'];
        $curso = (int) DB::table('core.seccion')->where('id_seccion', $this->f['secciones']['TRUJILLO'])->value('id_curso_plan');
        $componente = Livewire::actingAs($u)->test(GestionAcademica::class)
            ->set('plan', (string) $this->f['plan'])->set('periodo', (string) $p);
        DB::enableQueryLog();
        DB::flushQueryLog();
        try {
            $componente->call('guardarBorradorDemanda', [$curso.'.demanda' => '18'])->assertHasNoErrors();
            $sql = implode("\n", array_column(DB::getQueryLog(), 'query'));
            self::assertStringNotContainsString('propuesta_sedes', $sql);
            self::assertStringNotContainsString('actividad_planificada', $sql);
            self::assertStringNotContainsString('seccion_planificada', $sql);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_demanda_unica_y_capacidades_predeterminadas(): void
    {
        $p = $this->f['periodos'][0];
        $u = $this->f['usuarios']['secretaria'];
        $curso = (int) DB::table('core.seccion')->where('id_seccion', $this->f['secciones']['TRUJILLO'])->value('id_curso_plan');
        $clave = ['id_periodo' => $p, 'id_curso_plan' => $curso, 'sede' => 'TRUJILLO', 'tipo' => 'REGULAR'];
        $oferta = new PrepararOfertaSedes(DB::connection());
        $room = DB::table('core.ambiente')->insertGetId(['codigo' => 'LAB-REPETICION', 'nombre' => 'Laboratorio de prueba', 'tipo' => 'LAB', 'capacidad' => 4, 'estado' => 'ACTIVO'], 'id_ambiente');
        DB::table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $room, 'sede' => 'TRUJILLO']);
        $oferta->guardar($u, $p, 'TRUJILLO', [$curso => ['demanda' => 89]]);
        $v = DB::table('gestion_horarios.vacante_sede')->where($clave)->first();
        self::assertSame(89, (int) $v->demanda);
        self::assertSame(89, (int) $v->vacantes);
        self::assertNull($v->capacidad);
        self::assertNull($v->capacidad_lab);
        DB::table('core.curso')->whereIn('id_curso', DB::table('core.curso_plan')->where('id_curso_plan', $curso)->select('id_curso'))->update(['horas_laboratorio' => 1]);
        $oferta->guardar($u, $p, 'TRUJILLO', [$curso => ['demanda' => 89, 'vacantes' => 1]]);
        $v = DB::table('gestion_horarios.vacante_sede')->where($clave)->first();
        self::assertSame(89, (int) $v->vacantes);
        self::assertSame(20, (int) $v->capacidad_lab);
        $room = DB::table('core.ambiente')->insertGetId(['codigo' => 'LAB-DEMANDA', 'nombre' => 'Laboratorio de prueba', 'tipo' => 'Laboratorio', 'capacidad' => 15, 'estado' => 'Activo'], 'id_ambiente');
        DB::table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $room, 'sede' => 'TRUJILLO']);
        $oferta->dimensionar($u, $p, 'TRUJILLO', [$curso]);
        $secs = DB::table('gestion_horarios.seccion_planificada')->where('id_periodo', $p)->where('sede', 'TRUJILLO')->where('id_curso_plan', $curso)->orderBy('codigo')->get();
        self::assertSame([18, 18, 18, 18, 17], $secs->pluck('poblacion')->map(fn ($n) => (int) $n)->all());
        $labs = DB::table('gestion_horarios.actividad_planificada')->whereIn('seccion', $secs->pluck('id'))->where('tipo', 'LAB')->get();
        self::assertSame(89, (int) $labs->sum('poblacion'));
        self::assertLessThanOrEqual(15, (int) $labs->max('poblacion'));
    }

    public function test_generar_editar_validar_aprobar_publicar_y_exportar_una_misma_identidad(): void
    {
        [$p,$u] = $this->preparar();
        $motor = new MotorSedes(DB::connection());
        $r = $motor->generar($u, $p, 5);
        self::assertContains($r['estado'], ['OPTIMAL', 'FEASIBLE'], json_encode($r));
        $serv = new PropuestasHorarios(DB::connection());
        $id = $r['propuesta_id'];
        $propuesta = $serv->leer($id);
        self::assertSame('GENERADO', $propuesta['registro']->estado);
        self::assertCount(4, $r['sesiones']);
        $sesion = $r['sesiones'][0];
        $serv->editar($u, $id, 1, $sesion['sesion_motor'], $sesion);
        self::assertTrue($serv->validar($u, $id)['valida']);
        $dir = $this->f['usuarios']['director_escuela'];
        $serv->decidir($dir, $id, 'aprobar');
        $serv->decidir($dir, $id, 'publicar');
        $p1 = $serv->leer($id);
        self::assertSame('PUBLICADO', $p1['registro']->estado);
        try {
            $serv->decidir($dir, $id, 'aprobar');
            self::fail('Una versión publicada debe conservar su estado.');
        } catch (ValidationException $error) {
            self::assertStringContainsString('cerrada', $error->getMessage());
        }
        self::assertSame('PUBLICADO', $serv->leer($id)['registro']->estado);
        self::assertGreaterThan(1, DB::table('gestion_horarios.revision_propuesta')->where('propuesta', $id)->count());
        self::assertSame(4, (new PresentacionPropuesta(DB::connection()))->publicadas($p)->count());
        $datos = (new PresentacionPropuesta(DB::connection()))->datos($p1, ['sede' => 'VALLE_JEQUETEPEQUE']);
        self::assertCount(2, $datos['sesiones']);
        $export = new ExportacionHorarios(DB::connection());
        self::assertStringStartsWith('%PDF', $export->pdf($datos));
        self::assertStringStartsWith('PK', $export->xlsx($datos));
        $this->actingAs($u)->get('/gestion-horarios/consulta?periodo='.$p.'&sede=VALLE_JEQUETEPEQUE')->assertOk()->assertSee('Valle Jequetepeque');
        $copia = $serv->duplicar($u, $id);
        self::assertSame('BORRADOR', $serv->leer($copia)['registro']->estado);
    }

    public function test_editor_rechaza_trujillo_en_dia_reservado_y_no_modifica_borrador(): void
    {
        [$p,$u] = $this->preparar();
        $serv = new PropuestasHorarios(DB::connection());
        $id = $serv->crear($u, $p);
        $e = $serv->leer($id)['entrada'];
        $a = collect($e['actividades'])->firstWhere('sede_id', 'TRUJILLO');
        $room = collect($e['ambientes'])->firstWhere('sede_id', 'TRUJILLO');
        try {
            $serv->editar($u, $id, 1, $a['id'].':1', ['actividad_id' => $a['id'], 'dia' => 'LUNES', 'inicio' => 7, 'fin' => 9, 'ambiente_id' => $room['id']]);
            self::fail('Debe rechazar H24.');
        } catch (ValidationException $error) {
            self::assertNotEmpty($error->errors());
            self::assertStringContainsString('sección', $error->getMessage());
            self::assertStringNotContainsString($a['id'], $error->getMessage());
        }
        self::assertSame(1, (int) $serv->leer($id)['registro']->revision);
        self::assertSame([], $serv->leer($id)['resultado']['sesiones']);
    }

    public function test_no_publica_si_cambia_preparacion_tras_aprobacion(): void
    {
        [$p,$u,$curso] = $this->preparar();
        $r = (new MotorSedes(DB::connection()))->generar($u, $p, 5);
        $serv = new PropuestasHorarios(DB::connection());
        $serv->decidir($this->f['usuarios']['director_escuela'], $r['propuesta_id'], 'aprobar');
        (new PrepararOfertaSedes(DB::connection()))->guardar($u, $p, 'TRUJILLO', [$curso => ['demanda' => 25, 'vacantes' => 24, 'capacidad' => 20]]);
        $this->expectException(ValidationException::class);
        $serv->decidir($this->f['usuarios']['director_escuela'], $r['propuesta_id'], 'publicar');
    }

    public function test_secretaria_no_puede_aprobar_y_borrador_incompleto_no_es_publicable(): void
    {
        [$p,$u] = $this->preparar();
        $serv = new PropuestasHorarios(DB::connection());
        $id = $serv->crear($u, $p);
        self::assertFalse($serv->validar($u, $id)['valida']);
        $this->expectException(HttpException::class);
        $serv->decidir($u, $id, 'aprobar');
    }

    public function test_compartidas_usan_una_sesion_fisica_y_respetan_poblacion_de_cada_seccion(): void
    {
        [$p,$u] = $this->preparar();
        $oferta = new PrepararOfertaSedes(DB::connection());
        $ids = DB::table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('s.id_periodo', $p)->where('s.sede', 'TRUJILLO')->pluck('a.id')->all();
        $oferta->compartir($u, $p, $ids, true);
        DB::table('core.ambiente')->whereIn('id_ambiente', DB::table('gestion_horarios.ambiente_sede')->where('sede', 'TRUJILLO')->select('id_ambiente'))->update(['capacidad' => 30]);
        $motor = new MotorSedes(DB::connection());
        $e = $motor->entrada($p);
        $compartida = collect($e['actividades'])->firstWhere('poblacion_compartida', 'POBLACION_COMPARTIDA_AGREGADA_V1');
        self::assertNotNull($compartida);
        self::assertSame(24, $compartida['poblacion_estimada']);
        self::assertSame([], $compartida['estudiantes']);
        $r = $motor->generar($u, $p, 5);
        self::assertContains($r['estado'], ['OPTIMAL', 'FEASIBLE'], json_encode($r));
        self::assertCount(3, $r['sesiones']);
        $p1 = (new PropuestasHorarios(DB::connection()))->leer($r['propuesta_id']);
        self::assertCount(2, (new PresentacionPropuesta(DB::connection()))->datos($p1, ['sede' => 'TRUJILLO'])['sesiones']);
    }

    public function test_sesiones_fijadas_se_conservan_al_regenerar_y_no_se_pueden_mover(): void
    {
        [$p,$u] = $this->preparar();
        $motor = new MotorSedes(DB::connection());
        $r = $motor->generar($u, $p, 5);
        $serv = new PropuestasHorarios(DB::connection());
        $s = $r['sesiones'][0];
        $serv->fijar($u, $r['propuesta_id'], 1, $s['sesion_motor'], true);
        $nueva = $motor->generar($u, $p, 5, false, $r['propuesta_id']);
        self::assertContains($nueva['estado'], ['OPTIMAL', 'FEASIBLE'], json_encode($nueva));
        $fija = collect($nueva['sesiones'])->firstWhere('sesion_motor', $s['sesion_motor']);
        self::assertSame($s['dia'], $fija['dia']);
        self::assertSame($s['inicio'], $fija['inicio']);
        $actividadParcial = collect($r['sesiones'])->first(fn ($fila) => $fila['actividad_id'] !== $s['actividad_id'])['actividad_id'];
        $parcial = $motor->generar($u, $p, 5, false, $r['propuesta_id'], [$actividadParcial]);
        self::assertContains($parcial['estado'], ['OPTIMAL', 'FEASIBLE'], json_encode($parcial));
        self::assertSame('BORRADOR', $serv->leer($parcial['propuesta_id'])['registro']->estado);
        foreach ($r['sesiones'] as $previa) {
            if ($previa['actividad_id'] === $actividadParcial) {
                continue;
            }
            $conservada = collect($parcial['sesiones'])->firstWhere('sesion_motor', $previa['sesion_motor']);
            foreach (['dia', 'inicio', 'fin', 'ambiente_id'] as $campo) {
                self::assertSame($previa[$campo], $conservada[$campo]);
            }
        }
        $this->expectException(ValidationException::class);
        $serv->editar($u, $r['propuesta_id'], 2, $s['sesion_motor'], null);
    }

    public function test_repeticion_conserva_el_ciclo_asistente_y_los_subgrupos_de_laboratorio(): void
    {
        [$p,$u,$curso] = $this->preparar();
        $oferta = new PrepararOfertaSedes(DB::connection());
        DB::table('core.curso')->whereIn('id_curso', DB::table('core.curso_plan')->where('id_curso_plan', $curso)->select('id_curso'))->update(['horas_laboratorio' => 1]);
        $oferta->guardar($u, $p, 'TRUJILLO', [$curso => ['demanda' => 8, 'vacantes' => 8, 'capacidad' => 10, 'capacidad_lab' => 4, 'tipo' => 'REPETICION', 'ciclo_asistente' => 4]]);
        $oferta->dimensionar($u, $p, 'TRUJILLO', [$curso]);
        $sec = DB::table('gestion_horarios.seccion_planificada')->where('id_periodo', $p)->where('tipo', 'REPETICION')->first();
        $labs = DB::table('gestion_horarios.actividad_planificada')->where('seccion', $sec->id)->where('tipo', 'LAB')->get();
        self::assertCount(2, $labs);
        self::assertSame(8, (int) $labs->sum('poblacion'));
        self::assertSame(4, $sec->ciclo_asistente);
        DB::table('gestion_horarios.seccion_planificada')->where('id_periodo', $p)->where('tipo', 'REGULAR')->update(['activa' => false]);

        $oferta->asignar($u, $p, DB::table('gestion_horarios.actividad_planificada')->where('seccion', $sec->id)->pluck('id')->all(), $this->f['docente']);
        $r = (new MotorSedes(DB::connection()))->generar($u, $p, 5);
        self::assertContains($r['estado'], ['OPTIMAL', 'FEASIBLE'], json_encode($r));
        self::assertCount(3, $r['sesiones']);
    }

    public function test_registrar_dos_ambientes_seguidos_conserva_ambos_registros(): void
    {
        $c = Livewire::actingAs($this->f['usuarios']['secretaria'])->test(DocentesPorSede::class, ['periodo' => $this->f['periodos'][0], 'integrado' => true]);
        $c->set('sede', 'VALLE_JEQUETEPEQUE')->set('codigoAmbiente', 'LAB-NUEVO-TEST')->set('nombreAmbiente', 'Laboratorio nuevo')->set('tipoAmbiente', 'LAB')->set('capacidadAmbiente', 5)->call('guardarAmbiente')->assertHasNoErrors()->assertSet('ambienteEditar', '');
        $c->set('codigoAmbiente', 'AULA-NUEVO-TEST')->set('nombreAmbiente', 'Aula nueva')->set('tipoAmbiente', 'AULA')->set('capacidadAmbiente', 20)->call('guardarAmbiente')->assertHasNoErrors();
        self::assertSame(2, DB::table('core.ambiente')->whereIn('codigo', ['LAB-NUEVO-TEST', 'AULA-NUEVO-TEST'])->count());
    }

    public function test_cambiar_distribucion_preserva_horas_y_convierte_en_borrador_incompleto(): void
    {
        [$p,$u] = $this->preparar();
        $r = (new MotorSedes(DB::connection()))->generar($u, $p, 5);
        $serv = new PropuestasHorarios(DB::connection());
        $id = $r['propuesta_id'];
        $actividad = $r['sesiones'][0]['actividad_id'];
        $serv->actualizarActividad($u, $id, 1, $actividad, $this->f['docente'], [1, 1]);
        $cambio = $serv->leer($id);
        self::assertSame('BORRADOR', $cambio['registro']->estado);
        self::assertCount(3, $cambio['resultado']['sesiones']);
        self::assertSame([1, 1], collect($cambio['entrada']['actividades'])->firstWhere('id', $actividad)['duraciones']);
        self::assertFalse($serv->validar($u, $id)['valida']);
    }

    public function test_secretaria_y_director_reciben_todas_las_rutas_administrativas_del_portal(): void
    {
        foreach (['secretaria', 'director_escuela'] as $rol) {
            $usuario = $this->f['usuarios'][$rol];
            $usuario->roles->each(fn ($r) => $r->revokePermissionTo('gestion-horarios.view'));
            foreach (['', '/oferta-academica', '/secciones', '/asignacion-docente', '/disponibilidad-docente', '/ambientes', '/restricciones', '/preparacion-generacion', '/horarios', '/periodos', '/revisiones'] as $ruta) {
                $this->actingAs($usuario)->get('/gestion-horarios/administracion'.$ruta.'?periodo='.$this->f['periodos'][0].'&plan='.$this->f['plan'])->assertOk()->assertDontSee('No se ha verificado la escuela');
            }
        }
    }

    public function test_recalcular_conserva_distribucion_y_copia_asignaciones_entre_periodos(): void
    {
        [$p, $u, $curso] = $this->preparar();
        $oferta = new PrepararOfertaSedes(DB::connection());
        $secciones = DB::table('gestion_horarios.seccion_planificada')->where('id_periodo', $p)->where('sede', 'TRUJILLO')->pluck('id');
        $actividad = DB::table('gestion_horarios.actividad_planificada')->whereIn('seccion', $secciones)->value('id');
        $oferta->distribuirHoras($u, $actividad, [1, 1]);
        $oferta->dimensionar($u, $p, 'TRUJILLO', [$curso]);
        self::assertSame([1, 1], json_decode(DB::table('gestion_horarios.actividad_planificada')->where('id', $actividad)->value('duraciones'), true));
        $destino = $this->f['periodos'][1];
        $oferta->guardar($u, $destino, 'TRUJILLO', [$curso => ['demanda' => 24, 'vacantes' => 24, 'capacidad' => 20]]);
        $oferta->dimensionar($u, $destino, 'TRUJILLO', [$curso]);
        $oferta->copiarPeriodo($u, $p, $destino, 'TRUJILLO');
        $asignadas = DB::table('gestion_horarios.actividad_planificada as a')->join('gestion_horarios.seccion_planificada as s', 's.id', '=', 'a.seccion')->where('s.id_periodo', $destino)->pluck('a.docente');
        self::assertCount(2, $asignadas);
        self::assertSame([$this->f['docente']], $asignadas->unique()->all());
    }

    public function test_copiar_distribucion_respeta_ambientes_y_rechaza_cruces(): void
    {
        [$p, $u] = $this->preparar();
        $tag = substr((string) Str::uuid(), 0, 8);
        $persona = DB::table('core.persona')->insertGetId(['tipo_documento' => 'PRUEBA', 'numero_documento' => $tag, 'nombres' => 'Segundo docente', 'apellido_paterno' => 'Prueba'], 'id_persona');
        $datosDocente = (array) DB::table('core.docente')->where('id_docente', $this->f['docente'])->first();
        unset($datosDocente['id_docente']);
        $datosDocente['id_persona'] = $persona;
        $datosDocente['codigo_docente'] = 'COPIA-'.$tag;
        $docente = DB::table('core.docente')->insertGetId($datosDocente, 'id_docente');
        (new PlanificacionSedes(DB::connection()))->guardar($u, $p, $docente, 0, '', array_map(fn ($h) => $this->f['bloques'][$p][$h].':MARTES', range(7, 12)), []);
        $secs = DB::table('gestion_horarios.seccion_planificada')->where('id_periodo', $p)->where('sede', 'TRUJILLO')->orderBy('codigo')->get();
        $acts = DB::table('gestion_horarios.actividad_planificada')->whereIn('seccion', $secs->pluck('id'))->get()->keyBy('seccion');
        (new PrepararOfertaSedes(DB::connection()))->asignar($u, $p, [$acts[$secs[1]->id]->id], $docente);
        $room = DB::table('core.ambiente')->insertGetId(['codigo' => 'COPIA-'.$tag, 'nombre' => 'Aula para copia', 'tipo' => 'AULA', 'capacidad' => 20, 'estado' => 'ACTIVO'], 'id_ambiente');
        DB::table('gestion_horarios.ambiente_sede')->insert(['id_ambiente' => $room, 'sede' => 'TRUJILLO']);
        $serv = new PropuestasHorarios(DB::connection());
        $id = $serv->crear($u, $p);
        $originalRoom = collect($serv->leer($id)['entrada']['ambientes'])->firstWhere('sede_id', 'TRUJILLO')['id'];
        $a = $acts[$secs[0]->id]->id;
        $serv->editar($u, $id, 1, $a.':1', ['actividad_id' => $a, 'dia' => 'MARTES', 'inicio' => 7, 'fin' => 9, 'ambiente_id' => $originalRoom]);
        $serv->copiarDistribucion($u, $id, 2, $secs[0]->id, $secs[1]->id, (string) $room);
        $resultado = $serv->leer($id);
        self::assertCount(2, $resultado['resultado']['sesiones']);
        self::assertSame([7], array_values(array_unique(array_column($resultado['resultado']['sesiones'], 'inicio'))));
        try {
            $serv->copiarDistribucion($u, $id, 3, $secs[0]->id, $secs[1]->id, $originalRoom);
            self::fail('El cruce de ambientes debe rechazarse.');
        } catch (ValidationException $error) {
            self::assertNotEmpty($error->errors());
        }
        self::assertSame(3, (int) $serv->leer($id)['registro']->revision);
    }
}
