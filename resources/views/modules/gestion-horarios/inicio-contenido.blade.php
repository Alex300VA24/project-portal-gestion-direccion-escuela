@if (! $puedeAdministrar && auth()->check() && auth()->user()->hasAnyRole(['alumno','profesor']) && !auth()->user()->hasAnyRole(['director_escuela','secretaria']))
    @include('modules.gestion-horarios.inicio-lectura')
@else
{{-- El CSS se limita a Gestión de Horarios y no afecta a otros módulos. --}}
@include('modules.gestion-horarios.inicio-estilos')
@include('modules.gestion-horarios.interfaz-estilos')

<div class="gh-home">
    @unless ($puedeAdministrar)
        @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Inicio', 'icono' => 'home'])
    @endunless

    @if ($puedeAdministrar)
        @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Inicio', 'icono' => 'home'])
        <section class="gh-admin" aria-label="Administración académica">
            <div class="gh-admin__grid">
                @foreach ([
                    ['gestion-horarios.oferta', 'Demanda académica', 'Prematrícula y registro manual'],
                    ['gestion-horarios.secciones', 'Secciones', 'Distribución y subgrupos'],
                    ['gestion-horarios.asignacion-docente', 'Asignación docente', 'Cursos y carga académica'],
                    ['gestion-horarios.disponibilidad-docente', 'Disponibilidad docente', 'Franjas horarias y sedes'],
                    ['gestion-horarios.periodos', 'Periodos académicos', 'Calendario'],
                    ['gestion-horarios.restricciones', 'Restricciones', 'Reglas académicas'],
                ] as [$ruta, $titulo, $detalle])
                    <a class="gh-admin__tile" href="{{ route($ruta) }}">
                        <strong>{{ $titulo }}</strong><span aria-hidden="true">→</span>
                        <small>{{ $detalle }}</small>
                    </a>
                @endforeach
            </div>
            <a class="gh-admin__primary" href="{{ route('gestion-horarios.horarios') }}">
                <div><strong>Planificación de horarios</strong><small>Generación, edición, validación y publicación</small></div>
                <span aria-hidden="true">→</span>
            </a>
            <div class="gh-admin__grid">
                @if ($revisionesDisponibles ?? false)
                    <a class="gh-admin__tile" href="{{ route('gestion-horarios.revisiones') }}"><strong>Revisiones de oferta</strong><span aria-hidden="true">→</span></a>
                @endif
                <a class="gh-admin__tile" href="{{ route('gestion-horarios.consulta-publicados') }}"><strong>Horarios publicados</strong><span aria-hidden="true">→</span></a>
                <a class="gh-admin__tile" href="{{ route('gestion-horarios.panel') }}"><strong>Panel de ambientes</strong><span aria-hidden="true">→</span></a>
            </div>
        </section>
    @elseif (auth()->guest())
        <section class="gh-home__access" aria-labelledby="gh-acceso-titulo">
            <h2 id="gh-acceso-titulo">Administración académica</h2>
            <p>Para acceder a la administración de horarios, inicie sesión con una cuenta que tenga el rol institucional correspondiente.</p>
            <a class="gh-home__button" href="{{ route('login') }}">Iniciar sesión <span aria-hidden="true">→</span></a>
        </section>
    @endif

    @if (! $puedeAdministrar && auth()->check() && auth()->user()->hasRole('profesor', 'web'))
        <section class="gh-home__public" aria-labelledby="gh-disponibilidad-propia">
            <div class="gh-home__public-content"><div><h2 id="gh-disponibilidad-propia">Mi espacio docente</h2><p>Consulte su horario publicado y disponibilidad docente. El acceso personal requiere que su cuenta esté vinculada a su registro docente.</p></div></div>
            <a class="gh-home__button" href="{{ route('gestion-horarios.mi-horario') }}">Mi horario <span aria-hidden="true">→</span></a>
            <a class="gh-home__button" href="{{ route('gestion-horarios.mi-disponibilidad') }}">Consultar disponibilidad <span aria-hidden="true">→</span></a>
        </section>
    @endif
    @if (! $puedeAdministrar && auth()->check() && auth()->user()->hasRole('alumno', 'web'))
        <section class="gh-home__public" aria-labelledby="gh-horario-alumno">
            <div class="gh-home__public-content"><div><h2 id="gh-horario-alumno">Mi espacio académico</h2><p>Consulte el horario publicado por ciclo y sección. Su horario personal estará disponible cuando se pueda verificar su matrícula vigente.</p></div></div>
            <a class="gh-home__button" href="{{ route('gestion-horarios.consulta-publicados') }}">Consultar horario</a>
            <a class="gh-home__button" href="{{ route('gestion-horarios.panel') }}">Panel de ambientes</a>
        </section>
    @endif
    @unless ($puedeAdministrar)
    <section class="gh-home__public" aria-labelledby="gh-publicados-titulo">
        <div class="gh-home__public-content">
            <span class="gh-home__public-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M7 3v4M17 3v4M3 10h18m-11 5 2 2 4-4" /></svg>
            </span>
            <div>
                <span class="gh-home__stage">Consulta académica</span>
                <h2 id="gh-publicados-titulo">Horarios publicados</h2>
                <p>Consulte los horarios que se encuentren publicados por la Escuela.</p>
            </div>
        </div>
        <a class="gh-home__button" href="{{ auth()->check() ? route('gestion-horarios.consulta-publicados') : route('gestion-horarios.catalogo-publico') }}">Ver horarios publicados <span aria-hidden="true">→</span></a>
        @auth<a class="gh-home__button" href="{{ route('gestion-horarios.panel') }}">Panel de ambientes <span aria-hidden="true">→</span></a>@endauth
    </section>
    @endunless
</div>

@endif
