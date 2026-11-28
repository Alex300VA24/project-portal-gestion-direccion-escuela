<?php

namespace Tests\Feature\TesisProyectoTesis;

use App\Modules\TesisProyectoTesis\Database\Seeders\EscenariosTesisSeeder;
use App\Modules\TesisProyectoTesis\Database\Seeders\RubricaSeeder;
use App\Modules\TesisProyectoTesis\Models\CriterioRubrica;
use App\Modules\TesisProyectoTesis\Models\DetalleEvaluacion;
use App\Modules\TesisProyectoTesis\Models\Proyecto;
use App\Modules\TesisProyectoTesis\Models\Revision;
use App\Modules\TesisProyectoTesis\Models\Rubrica;
use App\Modules\TesisProyectoTesis\Services\RubricaService;
use App\Modules\TesisProyectoTesis\Support\Estados;
use Illuminate\Support\Facades\DB;

/**
 * Rúbrica gestionada por el Director por versiones: borrador único, publicación, versión por verificación
 * y seeders que no pisan lo publicado.
 */
final class RubricaGestionTest extends TesisTestCase
{
    private const R = 'tesis-proyecto-tesis.director.rubrica';

    private function vigente(): Rubrica
    {
        return Rubrica::query()->where('estado', Rubrica::VIGENTE)->firstOrFail();
    }

    private function borrador(): ?Rubrica
    {
        return Rubrica::query()->where('estado', Rubrica::BORRADOR)->first();
    }

    private function director(): static
    {
        return $this->como('director@portal.local');
    }

    private function crearBorrador(): Rubrica
    {
        $this->director()->post(route(self::R.'.borrador.crear'))->assertRedirect(route(self::R.'.borrador'))->assertSessionHasNoErrors();

        return $this->borrador();
    }

    private function criterio(Rubrica $r, int $orden): CriterioRubrica
    {
        return CriterioRubrica::query()->where('id_rubrica', $r->id_rubrica)->where('orden', $orden)->firstOrFail();
    }

    private function publicar(array $datos = ['confirmar' => '1'])
    {
        return $this->director()->post(route(self::R.'.borrador.publicar'), $datos);
    }

    /** Verificación del asesor por HTTP con todos los criterios de la versión del proyecto en «cumple» salvo los indicados. */
    private function verificarAsesor(Proyecto $p, array $cambios = [], string $accion = 'observaciones', ?string $rubrica = null)
    {
        $marcas = app(RubricaService::class)->criteriosDe($p)->map(fn () => 'cumple')->all();
        $obs = [];
        foreach ($cambios as $orden => $marca) {
            $marcas[$orden] = $marca;
            $obs[$orden] = 'Corregir el criterio '.$orden.'.';
        }

        return $this->como('asesor@portal.local')->post(route('tesis-proyecto-tesis.asesor.verificar.guardar', $p),
            array_filter(['marcas' => $marcas, 'obs' => $obs, 'accion' => $accion, 'rubrica' => $rubrica]));
    }

    private function proyectoConAsesor(array $alumnos = ['alumno@portal.local']): Proyecto
    {
        return $this->proyecto($alumnos, Estados::EN_DESARROLLO, asesor: 'asesor@portal.local');
    }

    // ----- Permisos -----

    public function test_solo_el_director_gestiona_la_rubrica(): void
    {
        $this->crearBorrador();
        $c = $this->criterio($this->borrador(), 1);
        $v = $this->vigente();

        $gets = [route(self::R), route(self::R.'.borrador'), route(self::R.'.version', $v)];
        $posts = [
            route(self::R.'.borrador.crear') => [],
            route(self::R.'.borrador.publicar') => ['confirmar' => '1'],
            route(self::R.'.borrador.descartar') => [],
            route(self::R.'.criterios.agregar') => ['seccion' => 'Ética', 'descripcion' => 'Criterio agregado por alguien sin permiso.', 'aplica_a' => 'Ambas'],
            route(self::R.'.criterios.actualizar', $c) => ['seccion' => 'X', 'descripcion' => 'Descripción cambiada sin permiso.', 'aplica_a' => 'Ambas'],
            route(self::R.'.criterios.mover', $c) => ['direccion' => 'bajar'],
            route(self::R.'.criterios.quitar', $c) => [],
            route(self::R.'.criterios.restaurar', $c) => [],
        ];

        foreach (['asesor@portal.local', 'jurado1@portal.local', 'secretaria@portal.local', 'alumno@portal.local'] as $correo) {
            foreach ($gets as $url) {
                $this->como($correo)->get($url)->assertForbidden();
            }
            foreach ($posts as $url => $datos) {
                $this->como($correo)->post($url, $datos)->assertForbidden();
            }
        }

        // Nada cambió: el borrador sigue con sus 26 criterios y la vigente intacta.
        $this->assertSame(26, $this->borrador()->criteriosActivos()->count());
        $this->assertSame($v->id_rubrica, $this->vigente()->id_rubrica);
        $this->assertSame(1, $this->criterio($this->borrador(), 1)->orden);

        $this->director()->get(route(self::R))->assertOk()->assertSee('Rúbrica de verificación')->assertSee('Historial de versiones');
        $this->director()->get(route(self::R.'.version', $v))->assertOk()->assertSee('Rúbrica · versión 1');
        // El borrador no se consulta como versión publicada.
        $this->director()->get(route(self::R.'.version', $this->borrador()))->assertForbidden();
    }

    public function test_menu_lateral_muestra_rubrica_solo_al_director(): void
    {
        $this->director()->get(route('tesis-proyecto-tesis.director.panel'))->assertOk()->assertSee(route(self::R), false);
        $this->como('secretaria@portal.local')->get(route('tesis-proyecto-tesis.secretaria.resoluciones'))->assertOk()->assertDontSee(route(self::R), false);
    }

    public function test_pantalla_muestra_vigente_por_seccion_conteos_e_historial(): void
    {
        $this->director()->get(route(self::R))->assertOk()
            ->assertSee('Versión vigente')
            ->assertSeeInOrder(['Título', 'Problema', 'Matriz de consistencia'])
            ->assertSee('Aplican a Proyecto (9.º ciclo)')->assertSee('18')
            ->assertSee('Aplican a Tesis (10.º ciclo)')->assertSee('25')
            ->assertSee('Carga inicial del sistema')
            ->assertSee('Crear borrador');
    }

    // ----- Borrador -----

    public function test_crear_borrador_copia_la_vigente_y_solo_puede_haber_uno(): void
    {
        $b = $this->crearBorrador();

        $this->assertSame(2, $b->version);
        $this->assertSame(26, $b->criteriosActivos()->count());
        $this->assertSame($this->idUsuario('director@portal.local'), (int) $b->creada_por);
        $this->assertSame(
            $this->vigente()->criteriosActivos()->pluck('descripcion')->all(),
            $b->criteriosActivos()->pluck('descripcion')->all(),
        );

        $this->director()->post(route(self::R.'.borrador.crear'))->assertSessionHasErrors('borrador');
        $this->assertSame(1, Rubrica::query()->where('estado', Rubrica::BORRADOR)->count());

        $this->director()->get(route(self::R))->assertOk()->assertSee('Continuar borrador (versión 2)')->assertDontSee('>Crear borrador<', false);
        $this->director()->get(route(self::R.'.borrador'))->assertOk()->assertSee('Borrador · versión 2')->assertSee('Solo tú lo ves');
    }

    public function test_agregar_editar_reordenar_quitar_y_restaurar_criterios(): void
    {
        $b = $this->crearBorrador();

        // Agregar: va al final.
        $this->director()->post(route(self::R.'.criterios.agregar'), [
            'seccion' => 'Ética', 'descripcion' => 'Declara el uso de herramientas de inteligencia artificial.', 'aplica_a' => 'Tesis', 'permite_no_aplica' => '1',
        ])->assertSessionHasNoErrors();
        $nuevo = $this->criterio($b, 27);
        $this->assertSame('Ética', $nuevo->seccion);
        $this->assertSame('Tesis', $nuevo->aplica_a);
        $this->assertTrue($nuevo->permite_no_aplica);

        // Editar.
        $c3 = $this->criterio($b, 3);
        $this->director()->post(route(self::R.'.criterios.actualizar', $c3), [
            'seccion' => 'Problema', 'descripcion' => 'Expone la relevancia, la justificación y los beneficiarios.', 'aplica_a' => 'Proyecto', 'criterio_editado' => $c3->uuid,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Expone la relevancia, la justificación y los beneficiarios.', $c3->refresh()->descripcion);
        $this->assertSame('Proyecto', $c3->aplica_a);
        $this->assertFalse($c3->permite_no_aplica);

        // Reordenar: el nuevo sube un lugar; el primero no puede subir más.
        $this->director()->post(route(self::R.'.criterios.mover', $nuevo), ['direccion' => 'subir'])->assertSessionHasNoErrors();
        $this->assertSame(26, $nuevo->refresh()->orden);
        $c1 = $this->criterio($b, 1);
        $this->director()->post(route(self::R.'.criterios.mover', $c1), ['direccion' => 'subir']);
        $this->assertSame(1, $c1->refresh()->orden);
        $this->director()->post(route(self::R.'.criterios.mover', $c1), ['direccion' => 'bajar']);
        $this->assertSame(2, $c1->refresh()->orden);

        // Quitar: queda Inactivo (no se borra) y sale de la numeración de los activos.
        $this->director()->post(route(self::R.'.criterios.quitar', $c3))->assertSessionHasNoErrors();
        $this->assertSame(CriterioRubrica::INACTIVO, $c3->refresh()->estado);
        $this->assertSame(26, $b->criteriosActivos()->count());
        $this->assertSame(range(1, 26), $b->criteriosActivos()->pluck('orden')->all());
        $this->director()->get(route(self::R.'.borrador'))->assertSee('Criterios quitados')->assertSee('beneficiarios');

        // Restaurar: vuelve al final.
        $this->director()->post(route(self::R.'.criterios.restaurar', $c3))->assertSessionHasNoErrors();
        $this->assertSame(CriterioRubrica::ACTIVO, $c3->refresh()->estado);
        $this->assertSame(27, $c3->orden);

        // La vigente no cambió en nada.
        $this->assertSame(26, $this->vigente()->criteriosActivos()->count());
        $this->assertSame('Expone la relevancia y la justificación de la investigación.', $this->criterio($this->vigente(), 3)->descripcion);
    }

    public function test_descartar_borrador_no_toca_la_vigente(): void
    {
        $b = $this->crearBorrador();
        $this->director()->post(route(self::R.'.criterios.quitar', $this->criterio($b, 1)));

        $this->director()->post(route(self::R.'.borrador.descartar'))->assertRedirect(route(self::R))->assertSessionHasNoErrors();

        $this->assertNull($this->borrador());
        $this->assertSame(0, CriterioRubrica::query()->where('id_rubrica', $b->id_rubrica)->count());
        $this->assertSame(1, $this->vigente()->version);
        $this->assertSame(26, $this->vigente()->criteriosActivos()->count());
        $this->director()->get(route(self::R.'.borrador'))->assertRedirect(route(self::R));
    }

    public function test_borrador_no_lo_usan_asesores_ni_jurados(): void
    {
        $b = $this->crearBorrador();
        $this->director()->post(route(self::R.'.criterios.quitar', $this->criterio($b, 1)));
        $p = $this->proyectoConAsesor();
        $this->entrega($p);

        $this->assertSame(1, app(RubricaService::class)->rubricaDe($p)->version);
        $this->como('asesor@portal.local')->get(route('tesis-proyecto-tesis.asesor.verificar', $p))->assertOk()
            ->assertSee('Rúbrica única · versión 1')->assertSee('18 criterios');
    }

    // ----- Validaciones -----

    public function test_validaciones_de_criterio(): void
    {
        $b = $this->crearBorrador();
        $existente = $this->criterio($b, 2)->descripcion;

        $this->director()->post(route(self::R.'.criterios.agregar'), ['seccion' => '', 'descripcion' => '', 'aplica_a' => 'Otra'])
            ->assertSessionHasErrors(['seccion', 'descripcion', 'aplica_a']);
        $this->director()->post(route(self::R.'.criterios.agregar'), ['seccion' => 'Problema', 'descripcion' => '  '.mb_strtoupper($existente).' ', 'aplica_a' => 'Ambas'])
            ->assertSessionHasErrors(['descripcion' => 'Ya existe un criterio con esa descripción (criterio 2).']);
        $c5 = $this->criterio($b, 5);
        $this->director()->post(route(self::R.'.criterios.actualizar', $c5), ['seccion' => 'Matriz de consistencia', 'descripcion' => $existente, 'aplica_a' => 'Ambas'])
            ->assertSessionHasErrors(['descripcion' => 'Ya existe un criterio con esa descripción (criterio 2).']);
        $this->director()->post(route(self::R.'.criterios.actualizar', $c5), ['seccion' => 'X', 'descripcion' => 'Una descripción válida y suficientemente larga.', 'aplica_a' => 'Ambas'])
            ->assertSessionHasErrors('seccion');
        $this->assertSame('El objetivo general y los específicos son coherentes con el problema.', $c5->refresh()->descripcion);
        // Guardar un criterio con su propia descripción no cuenta como repetida.
        $this->director()->post(route(self::R.'.criterios.actualizar', $c5), ['seccion' => 'Matriz de consistencia', 'descripcion' => $c5->descripcion, 'aplica_a' => 'Proyecto'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Proyecto', $c5->refresh()->aplica_a);

        $this->assertSame(26, $b->criteriosActivos()->count());
    }

    public function test_publicar_exige_confirmacion_y_criterios_para_cada_etapa(): void
    {
        $b = $this->crearBorrador();

        $this->publicar([])->assertSessionHasErrors(['confirmar' => 'Marca la casilla de confirmación para publicar la nueva versión.']);
        $this->assertNotNull($this->borrador());

        // Quitar todo lo que aplica a Tesis (los de «Ambas» y los de «Tesis»): queda solo el de «Proyecto».
        foreach (CriterioRubrica::query()->where('id_rubrica', $b->id_rubrica)->whereIn('aplica_a', ['Ambas', 'Tesis'])->get() as $c) {
            $this->director()->post(route(self::R.'.criterios.quitar', $c));
        }
        $this->director()->get(route(self::R.'.borrador'))->assertOk()->assertSee('Antes de publicar, corrige')
            ->assertSee('Debe haber al menos un criterio que aplique a Tesis');

        $this->publicar()->assertSessionHasErrors('publicar');
        $this->assertSame(Rubrica::BORRADOR, $b->refresh()->estado);
        $this->assertSame(1, $this->vigente()->version);
    }

    public function test_descripciones_repetidas_o_vacias_bloquean_la_publicacion(): void
    {
        $b = $this->crearBorrador();
        $c1 = $this->criterio($b, 1);
        // Datos que no pasan por el formulario (p. ej. una carga directa): la publicación los vuelve a validar.
        DB::table('tesis.criterio_rubrica')->where('id_criterio', $c1->id_criterio)->update(['seccion' => ' ']);

        $this->publicar()->assertSessionHasErrors('publicar');
        $this->assertSame(Rubrica::BORRADOR, $b->refresh()->estado);

        $gestion = app(\App\Modules\TesisProyectoTesis\Services\RubricaGestionService::class);
        $this->assertContains('El criterio 1 no tiene sección.', $gestion->erroresPublicacion($b));
    }

    // ----- Publicación -----

    public function test_publicar_deja_la_nueva_version_vigente_registra_y_avisa(): void
    {
        $this->proyecto(['alumno@portal.local'], Estados::EN_DESARROLLO, asesor: 'asesor@portal.local');
        $this->proyecto(['alumno2@portal.local'], Estados::EN_REVISION_JURADO, asesor: 'profesor@portal.local',
            jurados: ['Presidente' => 'jurado1@portal.local', 'Secretario' => 'jurado2@portal.local', 'Vocal' => 'jurado3@portal.local']);

        $b = $this->crearBorrador();
        $this->director()->post(route(self::R.'.criterios.quitar', $this->criterio($b, 20))); // único solo-Proyecto
        $this->director()->get(route(self::R.'.borrador'))->assertOk()->assertSee('No hay verificaciones en curso');

        $this->publicar(['confirmar' => '1', 'nota' => 'Se retira el criterio de aspectos administrativos.'])
            ->assertRedirect(route(self::R))->assertSessionHasNoErrors();

        $nueva = $this->vigente();
        $this->assertSame(2, $nueva->version);
        $this->assertSame($b->id_rubrica, $nueva->id_rubrica);
        $this->assertSame($this->idUsuario('director@portal.local'), (int) $nueva->publicada_por);
        $this->assertNotNull($nueva->publicada_en);
        $this->assertSame('Se retira el criterio de aspectos administrativos.', $nueva->nota_publicacion);
        $this->assertSame(Rubrica::HISTORICA, Rubrica::query()->where('version', 1)->value('estado'));
        $this->assertSame(1, Rubrica::query()->where('estado', Rubrica::VIGENTE)->count());
        $this->assertNull($this->borrador());

        foreach (['asesor@portal.local', 'profesor@portal.local', 'jurado1@portal.local', 'jurado2@portal.local', 'jurado3@portal.local'] as $docente) {
            $this->assertTrue(DB::table('comun.notificacion')->where('id_usuario_destino', $this->idUsuario($docente))->where('tipo_evento', 'rubrica.publicada')->exists(), $docente);
        }
        $this->assertFalse(DB::table('comun.notificacion')->where('id_usuario_destino', $this->idUsuario('alumno@portal.local'))->where('tipo_evento', 'rubrica.publicada')->exists());

        $this->director()->get(route(self::R))->assertOk()
            ->assertSee('Versión vigente <strong>2</strong>', false)
            ->assertSee('Se retira el criterio de aspectos administrativos.')
            ->assertSeeInOrder(['Versión 2', 'Vigente', 'Versión 1', 'Historial'])
            ->assertSee('Manuel Reyes Ortiz');
        $this->assertSame(17, app(RubricaService::class)->criterios('Proyecto')->count());
    }

    public function test_publicar_indica_las_verificaciones_en_curso(): void
    {
        $p = $this->proyectoConAsesor();
        $this->entrega($p);
        $this->verificarAsesor($p, [3 => 'no_cumple'])->assertSessionHasNoErrors();

        $this->crearBorrador();
        $this->director()->get(route(self::R.'.borrador'))->assertOk()
            ->assertSee('Hay 1 verificación en curso')->assertSee($p->codigo.' · Proyecto · v1')
            ->assertSee('Se completarán con la versión con la que empezaron');
    }

    // ----- Versiones en las verificaciones -----

    public function test_revision_antigua_conserva_su_version_y_sus_criterios(): void
    {
        $p = $this->proyectoConAsesor();
        $this->entrega($p);
        $this->verificarAsesor($p, [3 => 'no_cumple'])->assertSessionHasNoErrors();
        $revision = Revision::query()->where('tipo', 'Verificacion')->firstOrFail();
        $v1 = $this->vigente();
        $c3v1 = $this->criterio($v1, 3);

        // v2: cambia la redacción del criterio 3 y quita el 1.
        $b = $this->crearBorrador();
        $c3 = $this->criterio($b, 3);
        $this->director()->post(route(self::R.'.criterios.actualizar', $c3), ['seccion' => 'Problema', 'descripcion' => 'Redacción nueva del criterio de relevancia.', 'aplica_a' => 'Ambas']);
        $this->director()->post(route(self::R.'.criterios.quitar', $this->criterio($b, 1)));
        $this->publicar()->assertSessionHasNoErrors();

        // La revisión sigue ligada a la v1 y sus detalles a los criterios de la v1 (ninguno se borró ni cambió).
        $this->assertSame($v1->id_rubrica, (int) $revision->refresh()->id_rubrica);
        $this->assertSame(18, DetalleEvaluacion::query()->where('id_revision', $revision->id_revision)->count());
        $this->assertSame('Expone la relevancia y la justificación de la investigación.', $c3v1->refresh()->descripcion);
        $this->assertSame(CriterioRubrica::ACTIVO, $this->criterio($v1, 1)->estado);

        // Se muestra con su versión y su redacción original.
        $this->como('asesor@portal.local')->get(route('tesis-proyecto-tesis.asesor.verificar', $p))->assertOk()
            ->assertSee('Rúbrica · versión 1')
            ->assertSee('Expone la relevancia y la justificación de la investigación.')
            ->assertDontSee('Redacción nueva del criterio de relevancia.');
        $this->como('alumno@portal.local')->get(route('tesis-proyecto-tesis.alumno.proyecto.observaciones', $p))->assertOk()
            ->assertSee('Expone la relevancia y la justificación de la investigación.');

        // La versión 1 sigue consultable en el historial, con la revisión contada.
        $this->director()->get(route(self::R.'.version', $v1))->assertOk()->assertSee('1 revisión registrada con esta versión')
            ->assertSee('Expone la relevancia y la justificación de la investigación.');
    }

    public function test_verificacion_en_curso_se_completa_con_la_version_con_la_que_empezo(): void
    {
        $p = $this->proyectoConAsesor();
        $this->entrega($p);
        $this->verificarAsesor($p, [3 => 'no_cumple'])->assertSessionHasNoErrors();

        $b = $this->crearBorrador();
        $this->director()->post(route(self::R.'.criterios.quitar', $this->criterio($b, 1)));
        $this->publicar()->assertSessionHasNoErrors();

        // Nueva versión del documento: el asesor vuelve a verificar, con la v1 (18 criterios), no con la v2 (17).
        $this->entrega($p);
        $this->como('asesor@portal.local')->get(route('tesis-proyecto-tesis.asesor.verificar', $p))->assertOk()
            ->assertSee('Rúbrica única · versión 1')->assertSee('18 criterios')
            ->assertSee('empezó a verificarse con la')->assertSee('La vigente para las verificaciones nuevas es la versión 2');
        $this->verificarAsesor($p, [], 'conformidad')->assertSessionHasNoErrors();

        $ultima = Revision::query()->where('tipo', 'Verificacion')->orderByDesc('id_revision')->firstOrFail();
        $this->assertTrue($ultima->conforme);
        $this->assertSame(1, $ultima->rubrica->version);
        $this->assertSame(18, $ultima->detalles()->count());
    }

    public function test_verificacion_nueva_usa_la_version_publicada(): void
    {
        $b = $this->crearBorrador();
        $this->director()->post(route(self::R.'.criterios.quitar', $this->criterio($b, 1)));
        $this->director()->post(route(self::R.'.criterios.agregar'), ['seccion' => 'Ética', 'descripcion' => 'Incluye el consentimiento informado de los participantes.', 'aplica_a' => 'Proyecto']);
        $this->publicar()->assertSessionHasNoErrors();

        $p = $this->proyectoConAsesor();
        $this->entrega($p);
        $this->como('asesor@portal.local')->get(route('tesis-proyecto-tesis.asesor.verificar', $p))->assertOk()
            ->assertSee('Rúbrica única · versión 2')->assertSee('18 criterios')
            ->assertSee('Incluye el consentimiento informado de los participantes.')
            ->assertDontSee('empezó a verificarse con la');

        $this->verificarAsesor($p, [], 'conformidad')->assertSessionHasNoErrors();
        $r = Revision::query()->where('tipo', 'Verificacion')->firstOrFail();
        $this->assertSame(2, $r->rubrica->version);
        $this->assertSame(0, $r->detalles()->whereIn('id_criterio', CriterioRubrica::query()->where('id_rubrica', $this->criterio($b, 1)->id_rubrica)->where('estado', 'Inactivo')->select('id_criterio'))->count());
    }

    public function test_formulario_con_version_desactualizada_pide_recargar(): void
    {
        $p = $this->proyectoConAsesor();
        $this->entrega($p);
        $html = $this->como('asesor@portal.local')->get(route('tesis-proyecto-tesis.asesor.verificar', $p))->getContent();
        $this->assertStringContainsString('name="rubrica" value="'.$this->vigente()->uuid.'"', $html);
        $uuidV1 = $this->vigente()->uuid;

        $this->crearBorrador();
        $this->publicar()->assertSessionHasNoErrors();

        $this->verificarAsesor($p, [], 'conformidad', $uuidV1)
            ->assertSessionHasErrors(['marcas' => 'La Dirección publicó la versión 2 de la rúbrica mientras verificabas. Recarga la página: tus marcas no se guardaron.']);
        $this->assertSame(0, Revision::query()->where('tipo', 'Verificacion')->count());
    }

    // ----- Seeders -----

    public function test_rubrica_seeder_no_pisa_ni_reactiva_una_version_editada(): void
    {
        $b = $this->crearBorrador();
        $c2 = $this->criterio($b, 2);
        $this->director()->post(route(self::R.'.criterios.actualizar', $c2), ['seccion' => 'Problema', 'descripcion' => 'Situación problemática redactada por el Director.', 'aplica_a' => 'Ambas']);
        $this->publicar()->assertSessionHasNoErrors();

        $this->seed(RubricaSeeder::class);
        $this->seed(RubricaSeeder::class);

        $this->assertSame(2, $this->vigente()->version);
        $this->assertSame(1, Rubrica::query()->where('estado', Rubrica::VIGENTE)->count());
        $this->assertSame(Rubrica::HISTORICA, Rubrica::query()->where('version', 1)->value('estado'));
        $this->assertSame('Situación problemática redactada por el Director.', $c2->refresh()->descripcion);
        $this->assertSame(2, Rubrica::query()->count());

        // Tampoco toca un borrador en curso.
        $b3 = $this->crearBorrador();
        $this->seed(RubricaSeeder::class);
        $this->assertSame(Rubrica::BORRADOR, $b3->refresh()->estado);
    }

    public function test_rubrica_seeder_crea_la_version_1_si_no_hay_ninguna(): void
    {
        $this->assertSame(1, Rubrica::query()->count());
        $v1 = $this->vigente();
        $this->assertSame(1, $v1->version);
        $this->assertSame(RubricaSeeder::totalCriterios(), $v1->criteriosActivos()->count());
        $this->assertNotNull($v1->publicada_en);
        $this->assertNotNull($v1->uuid);
    }

    public function test_escenarios_demo_reinician_la_rubrica_en_local_o_testing(): void
    {
        $b = $this->crearBorrador();
        $this->director()->post(route(self::R.'.criterios.quitar', $this->criterio($b, 1)));
        $this->publicar()->assertSessionHasNoErrors();
        $this->crearBorrador();

        $this->seed(EscenariosTesisSeeder::class);

        $v = $this->vigente();
        $this->assertSame(1, $v->version);
        $this->assertSame(26, $v->criteriosActivos()->count());
        $this->assertNull($this->borrador());
        $this->assertSame(0, Rubrica::query()->where('version', '>', 1)->count());
        $this->assertFalse(DB::table('comun.notificacion')->where('tipo_evento', 'rubrica.publicada')->exists());
    }

    public function test_escenarios_conservan_como_historial_una_version_que_usa_una_revision_ajena_a_la_demo(): void
    {
        $this->crearBorrador();
        $this->publicar()->assertSessionHasNoErrors();
        $p = $this->proyectoConAsesor(); // alumno@: no es cuenta de los escenarios
        $this->entrega($p);
        $this->verificarAsesor($p, [3 => 'no_cumple'])->assertSessionHasNoErrors();

        $this->seed(EscenariosTesisSeeder::class);

        $this->assertSame(1, $this->vigente()->version);
        $this->assertSame(Rubrica::HISTORICA, Rubrica::query()->where('version', 2)->value('estado'));
        $this->assertSame(2, Revision::query()->where('id_entrega', $p->entregas()->value('id_entrega'))->firstOrFail()->rubrica->version);
    }
}
