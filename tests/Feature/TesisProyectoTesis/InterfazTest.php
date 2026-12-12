<?php

namespace Tests\Feature\TesisProyectoTesis;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\DB;

/**
 * Interfaz común: menú lateral con íconos y confirmación del coautor en el registro F1.
 * El comportamiento del menú se comprueba en el navegador. Aquí se verifica el
 * marcado de la navegación, los nombres accesibles y las acciones de cuenta.
 */
final class InterfazTest extends TesisTestCase
{
    /** Pantallas de cada carril: [cuenta, ruta, clave activa esperada, opciones del menú]. */
    private const CARRILES = [
        ['alumno@portal.local', 'alumno.panel', 'Inicio', 4],
        ['asesor@portal.local', 'asesor.proyectos', 'Mis proyectos', 1],
        ['jurado1@portal.local', 'jurado.sustentaciones', 'Sustentaciones', 2],
        ['director@portal.local', 'director.panel', 'Panel general', 3], // Panel general, Todos los proyectos, Rúbrica
        ['secretaria@portal.local', 'secretaria.actas', 'Actas y dictámenes', 3],
    ];

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }

    public function test_menu_lateral_tiene_icono_nombre_accesible_y_opcion_actual_en_cada_carril(): void
    {
        // asesor@ y jurado1@ solo tienen carril si integran un proyecto.
        $this->proyecto(['alumno2@portal.local'], asesor: 'asesor@portal.local', jurados: ['Presidente' => 'jurado1@portal.local']);

        foreach (self::CARRILES as [$correo, $ruta, $activa, $opciones]) {
            $html = $this->como($correo)->get(route('tesis-proyecto-tesis.'.$ruta))->assertOk()->getContent();
            $x = $this->xpath($html);

            $boton = $x->query('//button[contains(@class, "institution-sidebar-compact")]');
            $this->assertSame(0, $boton->length, "$ruta: sin botón de modo compacto");
            $this->assertSame(1, $x->query('//nav[@id="institution-module-nav"]')->length, "$ruta: aria-controls apunta al menú");

            $enlaces = $x->query('//nav[@id="institution-module-nav"]//a');
            $this->assertSame($opciones, $enlaces->length, "$ruta: opciones del menú");
            foreach ($enlaces as $a) {
                /** @var DOMElement $a */
                $etiqueta = trim($x->query('.//span[contains(@class, "institution-nav-label")]', $a)->item(0)?->textContent ?? '');
                $this->assertNotSame('', $etiqueta, "$ruta: cada opción tiene nombre visible");
                $this->assertStringStartsWith($etiqueta, $a->getAttribute('aria-label'), "$ruta: aria-label con el nombre de «{$etiqueta}»");

                $svg = $x->query('./*[local-name()="svg"]', $a)->item(0);
                $this->assertInstanceOf(DOMElement::class, $svg, "$ruta: «{$etiqueta}» tiene ícono");
                $this->assertSame('true', $svg->getAttribute('aria-hidden'));
                $this->assertSame(0, $x->query('./*[local-name()="circle" and @r="8"]', $svg)->length, "$ruta: «{$etiqueta}» tiene un ícono propio, no el genérico");
            }

            $actual = $x->query('//nav[@id="institution-module-nav"]//a[@aria-current="page"]');
            $this->assertSame(1, $actual->length, "$ruta: una sola opción marcada como actual");
            $this->assertStringStartsWith($activa, $actual->item(0)->getAttribute('aria-label'));
        }
    }

    public function test_insignia_del_menu_se_anuncia_en_el_nombre_accesible(): void
    {
        $this->como('alumno@portal.local');
        $menu = [
            ['clave' => 'avances', 'etiqueta' => 'Avances', 'url' => '/x', 'insignia' => 1],
            ['clave' => 'observaciones', 'etiqueta' => 'Observaciones', 'url' => '/y', 'insignia' => 3],
            ['clave' => 'inicio', 'etiqueta' => 'Inicio', 'url' => '/z', 'insignia' => 0],
        ];
        $html = (string) $this->withViewErrors([])->view('modules.tesis-proyecto-tesis.layout', ['tesisNav' => [
            'rol' => 'alumno', 'rolEtiqueta' => 'Estudiante', 'activo' => 'inicio', 'usuario' => 'Prueba', 'iniciales' => 'PR',
            'cambiarRol' => false, 'menu' => $menu, 'avisos' => [], 'noLeidas' => 0,
        ]]);
        $x = $this->xpath($html);
        $nombres = array_map(fn (DOMElement $a) => $a->getAttribute('aria-label'), iterator_to_array($x->query('//nav[@id="institution-module-nav"]//a')));

        $this->assertSame(['Avances, 1 pendiente', 'Observaciones, 3 pendientes', 'Inicio'], $nombres);
        foreach ($x->query('//aside[contains(@class, "institution-sidebar")]//span[contains(@class, "institution-nav-badge")]') as $insignia) {
            $this->assertSame('true', $insignia->getAttribute('aria-hidden'), 'La cifra visible no se lee dos veces');
        }
    }

    public function test_menu_se_cierra_en_celular_y_no_recupera_modo_compacto(): void
    {
        $html = $this->como('alumno@portal.local')->get(route('tesis-proyecto-tesis.alumno.panel'))->assertOk()->getContent();

        // La lectura de preferencias se protege cuando el navegador bloquea el almacenamiento.
        $this->assertMatchesRegularExpression('/try \{[^}]+localStorage\.getItem\(\'portal-theme\'\)[^}]+\} catch/s', $html);

        // El menú móvil vuelve a su control con Esc.
        $this->assertStringNotContainsString('tesis-proyecto-tesis.menu', $html);
        $this->assertStringContainsString('@click.outside=', $html);
        $this->assertStringContainsString('@keydown.escape="if (expanded', $html);
        $this->assertStringContainsString('$refs.menuToggle.focus()', $html);
    }

    public function test_portada_publica_usa_la_marca_del_modulo_sin_controles_de_cuenta(): void
    {
        $html = $this->get(route('tesis-proyecto-tesis.index'))->assertOk()->assertSee('Iniciar sesión para continuar')->getContent();

        $this->assertSame(0, $this->xpath($html)->query('//button[contains(@class, "institution-sidebar-compact")]')->length);
        $this->assertStringContainsString('institution-topbar', $html);
        $this->assertSame(0, $this->xpath($html)->query('//form[@action="'.route('logout').'"]')->length);
    }

    public function test_contenedor_propio_sin_la_navegacion_del_portal(): void
    {
        $this->proyecto(['alumno2@portal.local'], asesor: 'asesor@portal.local', jurados: ['Presidente' => 'jurado1@portal.local']);

        foreach (self::CARRILES as [$correo, $ruta]) {
            $html = $this->como($correo)->get(route('tesis-proyecto-tesis.'.$ruta))->assertOk()->getContent();
            $x = $this->xpath($html);

            // Documento propio del módulo: sin la barra del portal (logo, «Dashboard», nombre).
            $this->assertSame(1, substr_count($html, '<html'), "$ruta: un solo documento");
            $this->assertStringNotContainsString('<nav x-data="{ open: false }"', $html, "$ruta: sin la navegación del portal");
            $this->assertDoesNotMatchRegularExpression('/>\s*Dashboard\s*</', $html, "$ruta: sin el enlace «Dashboard» del portal");
            $this->assertSame(1, $x->query('//body[contains(@class, "tz-body")]')->length);

            // Menú lateral con la marca del módulo y barra superior con las migas.
            $marca = $x->query('//aside[contains(@class, "institution-sidebar")]/a[contains(@class, "institution-brand")]')->item(0);
            $this->assertStringContainsString('Tesis y Proyecto de Tesis', $marca->textContent);
            $this->assertStringContainsString('Escuela de Ingeniería Informática', $marca->textContent);
            $migas = $x->query('//header[contains(@class, "institution-topbar")]//nav[@aria-label="Ruta actual"]//li/*');
            $this->assertSame(['Portal', 'Tesis y Proyecto de Tesis'], array_map(fn (DOMElement $a) => trim($a->textContent), iterator_to_array($migas)));
            $this->assertSame(route('dashboard'), $migas->item(0)->getAttribute('href'));

            // Livewire y Vite según docs/DESIGN.md (sin Alpine aparte).
            $this->assertStringNotContainsString('alpinejs', $html, "$ruta: Alpine no se carga por separado");
        }
    }

    public function test_menu_de_usuario_con_perfil_cerrar_sesion_y_cambiar_de_modulo(): void
    {
        $html = $this->como('alumno@portal.local')->get(route('tesis-proyecto-tesis.alumno.panel'))->assertOk()->getContent();
        $x = $this->xpath($html);

        $panel = $x->query('//div[contains(@class, "institution-account-links")]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $panel);
        $this->assertSame(1, $x->query('//details[contains(@class, "institution-account-menu")]/summary')->length);

        $perfil = $x->query('.//button[normalize-space()="Mi perfil"]', $panel)->item(0);
        $this->assertSame('institution-profile-dialog', $perfil->getAttribute('aria-controls'));
        $this->assertSame(1, $x->query('./*[local-name()="svg"]', $perfil)->length);

        $salir = $x->query('.//form[.//button[normalize-space()="Cerrar sesión"]]', $panel)->item(0);
        $this->assertSame('POST', strtoupper($salir->getAttribute('method')));
        $this->assertSame(route('logout'), $salir->getAttribute('action'));
        $this->assertSame(1, $x->query('.//input[@name="_token"]', $salir)->length, 'Cerrar sesión lleva @csrf');

        $cambiar = $x->query('//div[contains(@class, "institution-sidebar-footer")]/button[normalize-space()="Cambiar de módulo"]')->item(0);
        $this->assertSame('dialog', $cambiar->getAttribute('aria-haspopup'));
        $this->assertSame(1, $x->query('//dialog[@id="'.$cambiar->getAttribute('aria-controls').'"]')->length);
        $this->assertSame(1, $x->query('./*[local-name()="svg"]', $cambiar)->length, 'Cambiar de módulo tiene ícono');
        $this->assertSame(['Ayuda', 'Volver al portal'], array_map(
            static fn ($nodo) => trim($nodo->textContent),
            iterator_to_array($x->query('preceding-sibling::*', $cambiar)),
        ));

        // Un solo rol: no aparece «Cambiar rol».
        $this->assertSame(0, $x->query('.//a[normalize-space()="Cambiar rol"]', $panel)->length);
    }

    public function test_ayuda_muestra_las_tareas_de_cada_carril(): void
    {
        $this->como('alumno@portal.local')->get(route('tesis-proyecto-tesis.alumno.panel'))->assertOk()
            ->assertSee('Cómo registrar tu proyecto')
            ->assertDontSee('Cómo dirigir los proyectos');

        $this->como('director@portal.local')->get(route('tesis-proyecto-tesis.director.panel'))->assertOk()
            ->assertSee('Cómo dirigir los proyectos')
            ->assertDontSee('Cómo registrar tu proyecto');
    }

    public function test_cambiar_rol_aparece_solo_con_mas_de_un_rol(): void
    {
        // asesor@ asesora un proyecto y es jurado de otro: tiene dos carriles.
        $this->proyecto(['alumno2@portal.local'], asesor: 'asesor@portal.local');
        $this->proyecto(['alumno3@portal.local'], asesor: 'profesor@portal.local', jurados: ['Vocal' => 'asesor@portal.local']);

        $html = $this->como('asesor@portal.local')->get(route('tesis-proyecto-tesis.asesor.proyectos'))->assertOk()->getContent();
        $enlace = $this->xpath($html)->query('//div[contains(@class, "institution-account-links")]//a[normalize-space()="Cambiar rol"]')->item(0);

        $this->assertInstanceOf(DOMElement::class, $enlace);
        $this->assertStringStartsWith(route('tesis-proyecto-tesis.index'), $enlace->getAttribute('href'));
    }

    public function test_boton_de_tema_usa_la_preferencia_comun_del_portal(): void
    {
        $html = $this->como('director@portal.local')->get(route('tesis-proyecto-tesis.director.panel'))->assertOk()->getContent();
        $x = $this->xpath($html);

        $boton = $x->query('//header[contains(@class, "institution-topbar")]//button[@aria-label="Tema oscuro"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $boton);
        $this->assertSame('button', $boton->getAttribute('type'));
        $this->assertStringContainsString('dark.toString()', $boton->getAttribute(':aria-pressed'));
        $this->assertSame(1, $x->query('./*[local-name()="svg"]', $boton)->length);

        // La preferencia se lee en el <head>, antes de pintar, con la misma clave que el resto del portal.
        [$head] = explode('</head>', $html, 2);
        $this->assertStringContainsString("localStorage.getItem('portal-theme')", $head);
        $this->assertStringContainsString("preferences.theme = 'dark'", $head);
        $this->assertStringContainsString("localStorage.setItem('portal-theme', document.documentElement.dataset.theme)", $html);
        // Valores oscuros de las variables del módulo.
        $this->assertStringContainsString('html[data-theme="dark"] .tz-body', $head);
    }

    public function test_registro_confirma_integrante_2_con_opcion_quitar(): void
    {
        $html = $this->como('alumno3@portal.local')->get(route('tesis-proyecto-tesis.alumno.proyecto.registrar'))->assertOk()->getContent();
        $x = $this->xpath($html);

        $estado = $x->query('//div[@id="coautor-estado"]')->item(0);
        $this->assertSame('status', $estado->getAttribute('role'));
        $this->assertSame('polite', $estado->getAttribute('aria-live'));
        $this->assertSame('coautor-estado', $x->query('//input[@id="coautor_codigo"]')->item(0)->getAttribute('aria-describedby'));

        $this->assertStringContainsString('Se agregará como integrante 2 al registrar el proyecto.', $html);
        $this->assertStringContainsString('No necesitas pulsar otro botón', $html);
        $quitar = $x->query('//div[@data-coautor="listo"]//button[normalize-space()="Quitar"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $quitar);
        $this->assertSame('button', $quitar->getAttribute('type'), 'Quitar no envía el formulario');
        $this->assertMatchesRegularExpression('/<button type="button" class="tz-btn tz-btn-secondary" @click="quitarCoautor\(\)"[^>]*>Quitar<\/button>/', $html);
        $this->assertSame(1, $x->query('//button[@type="submit" and normalize-space()="Registrar proyecto"]')->length, 'El único botón de envío es Registrar proyecto');

        // La búsqueda entrega lo que la confirmación muestra: nombre, código y disponibilidad.
        $codigo = (string) DB::table('core.estudiante as e')
            ->join('seguridad.usuario as u', 'u.id_persona', '=', 'e.id_persona')
            ->where('u.correo_institucional', 'alumno2@portal.local')->value('e.codigo_universitario');
        $this->como('alumno3@portal.local')->getJson(route('tesis-proyecto-tesis.alumno.coautor', ['codigo' => $codigo]))
            ->assertOk()->assertJson(['encontrado' => true, 'codigo' => $codigo, 'disponible' => true]);
    }
}
