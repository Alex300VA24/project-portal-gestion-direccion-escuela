@extends('layouts.cotecu')

@section('title', 'Auditoría')
{{-- El último crumb es el año de vigencia del plan, para no
     confundirlo entre planes distintos. --}}
@section('page-label', (string) ($plan->anio ?? 'Auditoría'))
@section('breadcrumb-label', 'Planes curriculares')
@section('breadcrumb-url', route('cotecu.planes.index'))

@section('content')
    @php
        $mallaUrl = route('cotecu.planes.auditar', ['registro' => $plan, 'vista' => 'malla']);
        $competenciasUrl = route('cotecu.planes.auditar', ['registro' => $plan, 'vista' => 'competencias']);
    @endphp
    {{-- Datos estáticos de las barras: textos de cada capacidad
         terminal y porcentaje por curso (nombre exacto de la malla). --}}
    <script>
        window.cotecuAuditoria = {
            ctTextos: {
                'CT 1.1': 'Maneja e integra cuatro habilidades básicas: abstracción, pensamiento sistémico, experimentación y trabajo en equipo.',
                'CT 1.2': 'Desarrolla proyectos con iniciativa y espíritu emprendedor.',
                'CT 1.3': 'Desarrolla la capacidad de aprendizaje de forma autónoma a lo largo de su vida.',
                'CT 1.4': 'Desarrolla la capacidad de desenvolverse y comunicarse eficazmente en equipo con la finalidad de alcanzar una meta común.',
                'CT 1.5': 'Comprende los aspectos y la responsabilidad profesional, ética, legal, de seguridad y social.',
                'CT 1.6': 'Realiza investigaciones con rigor científico.',
                'CT 1.7': 'Contribuye con los resultados de la investigación a resolver problemas de la comunidad nacional e internacional.',
                'CT 2.1': 'Aplica fundamentos matemáticos, principios algorítmicos y teoría de ciencia de la computación en el modelamiento y diseño de sistemas basados en computadora.',
                'CT 2.2': 'Aplica principios de diseño y desarrollo computacional en la construcción de sistemas de software de diversos tipos y complejidades, así como en nuevas arquitecturas de cómputo.',
                'CT 2.4': 'Desarrolla métodos y modelos eficientes para resolver problemas computacionales, que permitan alcanzar mayor progreso de la ciencia computacional y de la sociedad.',
                'CT 2.7': 'Reconoce y valora las relaciones entre Informática y Sociedad.'
            },
            capacidades: {
                'Desarrollo del Pensamiento Lógico Matemático': [['CT 1.1', 52], ['CT 1.4', 40], ['CT 1.6', 80]],
                'Estadística General': [['CT 1.1', 55], ['CT 1.4', 45], ['CT 1.6', 70]],
                'Matemática Discreta': [['CT 1.3', 60], ['CT 2.1', 75]],
                'Lenguajes Formales y Autómatas': [['CT 1.3', 50], ['CT 2.1', 70], ['CT 2.2', 65], ['CT 2.4', 60]],
                'Compiladores': [['CT 1.1', 55], ['CT 1.6', 75], ['CT 2.1', 70]],
                'Comunicación de Datos': [['CT 1.1', 45], ['CT 2.7', 60]],
                'Redes de Computadoras I': [['CT 1.2', 90]],
                'Redes de Computadoras II': [['CT 1.2', 92]],
                'Seguridad Informática': [['CT 1.1', 65], ['CT 2.1', 70], ['CT 2.7', 80]],
                'Proyecto de Competencia': [['CT 1.1', 90], ['CT 1.2', 92], ['CT 1.3', 88], ['CT 1.4', 90], ['CT 1.5', 95], ['CT 1.6', 86], ['CT 1.7', 90]]
            }
        };
    </script>
    <div class="quality-page" x-data="{ curso: null, ...window.cotecuAuditoria }" @abrir-curso.window="curso = $event.detail">
        <x-page-header title="{{ $plan->nombre }} {{ $plan->anio ?? '' }}">
            <x-slot:actions>
                <a class="institutional-secondary" href="{{ route('cotecu.planes.index') }}">Volver a planes</a>
            </x-slot:actions>
        </x-page-header>

        {{-- Navbar interno de la auditoría: misma pestaña, cambia la
             sección ?vista=; estilos reutilizados de calidad. --}}
        <nav class="quality-doctabs" aria-label="Sección de la auditoría" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
            <a href="{{ $mallaUrl }}" @if ($vista === 'malla') aria-current="page" @endif><strong>Malla curricular</strong><small>Cursos por ciclo</small></a>
            <a href="{{ $competenciasUrl }}" @if ($vista === 'competencias') aria-current="page" @endif><strong>Competencias de Egreso</strong><small>Capacidades y perfiles</small></a>
        </nav>

        @if ($vista === 'malla')
            {{-- El HTML lo puso el usuario en el disco privado
                 (mallas/<año>.html, con bgcolor por curso); los
                 estilos van acá para no tocar portal.css (archivos
                 tuyos sin commitear); el wrapper se sale un poco de
                 los márgenes de contenido con margin/padding
                 negativo y las celdas quedan como recuadros
                 separados con border-spacing. --}}
            <style>
                .cotecu-malla { margin-inline: -2rem; padding-inline: 2rem; overflow-x: auto; }
                .cotecu-malla table { border-collapse: separate; border-spacing: 6px; }
                .cotecu-malla td { padding: 6px 10px; }
                .cotecu-malla th { background: none; padding: 6px 10px; }
                .cotecu-malla td { cursor: pointer; }
                .cotecu-malla td:hover { filter: brightness(.92); outline: 2px solid var(--quality-green, #0d7a50); }
                .ct-bar + .ct-bar { margin-top: 12px; }
                .ct-bar-head { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 4px; }
                .ct-bar-track { height: 10px; background: var(--quality-surface-alt, #eef0f3); border: 1px solid var(--quality-border, #dadde3); border-radius: 999px; overflow: hidden; }
                .ct-bar-fill { height: 100%; background: var(--quality-green, #0d7a50); border-radius: 999px; }
                .ct-aviso { margin-top: 16px; padding: 10px 12px; background: #fff4d6; border: 1px solid #e4b84f; border-radius: 8px; font-size: 13px; }
            </style>
            <div class="cotecu-malla">
                {!! $contenido !!}
            </div>
        @else
            {{-- Competencias de Egreso: contenido estático por ahora
                 (dos unidades con sus capacidades terminales);
                 estilos propios para no tocar portal.css. --}}
            <style>
                .cotecu-competencias { display: grid; gap: 16px; }
                .cotecu-competencias .uc { background: var(--quality-surface); border: 1px solid var(--quality-border); border-inline-start: 4px solid var(--quality-green); border-radius: 12px; padding: 18px 20px; }
                .cotecu-competencias .uc.uc-naranja { border-inline-start-color: #f59e0b; }
                .cotecu-competencias h3 { margin: 0 0 6px; font-size: 1.05rem; }
                .cotecu-competencias p { margin: 0; color: var(--quality-muted); }
                .cotecu-competencias h4 { margin: 16px 0 8px; color: var(--quality-muted); font-size: .78rem; text-transform: uppercase; letter-spacing: .05em; }
                .cotecu-competencias ul { list-style: none; margin: 0; padding: 0; display: grid; gap: 6px; }
                .cotecu-competencias li { display: flex; gap: 10px; align-items: baseline; background: var(--quality-surface-alt); border: 1px solid var(--quality-border); border-radius: 8px; padding: 8px 12px; }
                .cotecu-competencias .ct-code { flex: 0 0 auto; font-weight: 700; color: var(--navy, #123a6b); }
            </style>
            <div class="cotecu-competencias">
                <article class="uc">
                    <h3>Unidad de Competencia 1</h3>
                    <p>Participa en proyectos multidisciplinarios para resolver problemas computacionales en diferentes ámbitos de la sociedad demostrando su competencia profesional e integridad.</p>
                    <h4>Capacidades Terminales</h4>
                    <ul>
                        <li><span class="ct-code">CT 1.1</span> Maneja e integra cuatro habilidades básicas: abstracción, pensamiento sistémico, experimentación y trabajo en equipo.</li>
                        <li><span class="ct-code">CT 1.2</span> Desarrolla proyectos con iniciativa y espíritu emprendedor.</li>
                        <li><span class="ct-code">CT 1.3</span> Desarrolla la capacidad de aprendizaje de forma autónoma a lo largo de su vida.</li>
                        <li><span class="ct-code">CT 1.4</span> Desarrolla la capacidad de desenvolverse y comunicarse eficazmente en equipo con la finalidad de alcanzar una meta común.</li>
                        <li><span class="ct-code">CT 1.5</span> Comprende los aspectos y la responsabilidad profesional, ética, legal, de seguridad y social.</li>
                        <li><span class="ct-code">CT 1.6</span> Realiza investigaciones con rigor científico.</li>
                        <li><span class="ct-code">CT 1.7</span> Contribuye con los resultados de la investigación a resolver problemas de la comunidad nacional e internacional.</li>
                    </ul>
                </article>

                <article class="uc uc-naranja">
                    <h3>Unidad de Competencia 2</h3>
                    <p>Aplica con ética profesional conocimientos computacionales teórico-práctico-aplicación involucrándose como actor principal del desarrollo de la sociedad.</p>
                    <h4>Capacidades Terminales</h4>
                    <ul>
                        <li><span class="ct-code">CT 2.1</span> Aplica fundamentos matemáticos, principios algorítmicos y teoría de ciencia de la computación en el modelamiento y diseño de sistemas basados en computadora.</li>
                        <li><span class="ct-code">CT 2.2</span> Aplica principios de diseño y desarrollo computacional en la construcción de sistemas de software de diversos tipos y complejidades, así como en nuevas arquitecturas de cómputo.</li>
                        <li><span class="ct-code">CT 2.3</span> Realiza proyectos computacionales multidisciplinarios.</li>
                        <li><span class="ct-code">CT 2.4</span> Desarrolla métodos y modelos eficientes para resolver problemas computacionales, que permitan alcanzar mayor progreso de la ciencia computacional y de la sociedad.</li>
                        <li><span class="ct-code">CT 2.5</span> Diseña algoritmos eficientes para construir sistemas gestores de bases de datos, de redes, de inteligencia artificial, de procesamiento gráfico, etc.</li>
                        <li><span class="ct-code">CT 2.6</span> Proyecta y construye software base y de aplicación de alta calidad y bajo costo.</li>
                        <li><span class="ct-code">CT 2.7</span> Reconoce y valora las relaciones entre Informática y Sociedad.</li>
                    </ul>
                </article>
            </div>
        @endif

        {{-- Curso clickeable: cada celda con nombre abre este modal
             con las capacidades terminales del curso (mapa estático
             `capacidades`, vacío hasta que se carguen los datos). --}}
        <div class="quality-modal" x-cloak x-show="curso !== null" x-transition.opacity @keydown.escape.window="curso = null">
            <div class="quality-modal-backdrop" @click="curso = null"></div>
            <section class="quality-dialog" role="dialog" aria-modal="true" aria-labelledby="curso-title">
                <header>
                    <div><span class="quality-eyebrow">COTECU</span><h2 id="curso-title" x-text="curso || 'Curso'">Curso</h2></div>
                    <button class="quality-icon-button" type="button" @click="curso = null" aria-label="Cerrar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </header>
                <div class="quality-a11y-body">
                    <template x-if="(capacidades[curso] || []).length === 0">
                        <p>Este curso aún no tiene capacidades terminales registradas.</p>
                    </template>
                    <template x-for="c in (capacidades[curso] || [])" :key="c[0]">
                        <div class="ct-bar">
                            <div class="ct-bar-head"><strong x-text="c[0]"></strong><span x-text="c[1] + '%'"></span></div>
                            <div class="ct-bar-track"><div class="ct-bar-fill" :style="'width:' + c[1] + '%'"></div></div>
                            <p style="margin: 4px 0 0; font-size: 13px; color: var(--quality-muted);" x-text="ctTextos[c[0]] || ''"></p>
                        </div>
                    </template>
                    <p class="ct-aviso">El progreso mide qué tan útil es el curso para obtener la capacidad terminal. Es obtenido de las encuestas hechas a los alumnos, por lo que puede caer en la SUBJETIVIDAD</p>
                </div>
            </section>
        </div>

        {{-- Clic en las celdas de la malla: solo las que tienen curso. --}}
        <script>
            document.querySelectorAll('.cotecu-malla td').forEach(function (td) {
                var nombre = td.textContent.trim();
                if (!nombre) return;
                td.addEventListener('click', function () {
                    window.dispatchEvent(new CustomEvent('abrir-curso', { detail: nombre }));
                });
            });
        </script>
    </div>
@endsection
