@php
    $isStudentTracking = $module === 'seguimiento-estudiante';
    $moduleName = $isStudentTracking ? 'Seguimiento al Estudiante' : 'Gestión de Horarios';
    $moduleSubtitle = $isStudentTracking ? 'Tutoría y acompañamiento académico' : 'Planificación académica';
    $moduleHome = $isStudentTracking ? route('seguimiento-estudiante.index') : route('gestion-horarios.index');
    $icon = $isStudentTracking
        ? 'M4 20h16M5 16l4-4 3 3 6-6M14 9h4v4'
        : 'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zM8 3v4M16 3v4M3 10h18M12 13v3l2 1.5';
    $roleLabel = config('portal.roles.'.Auth::user()->getRoleNames()->first().'.label', 'Usuario institucional');
    $initials = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(Auth::user()->name, 0, 2));
@endphp

<div class="module-workspace" x-data="{ navigationOpen: false, dark: document.documentElement.dataset.theme === 'dark' }" @keydown.escape.window="navigationOpen = false">
    <div class="module-workspace-overlay" x-cloak x-show="navigationOpen" x-transition.opacity @click="navigationOpen = false" aria-hidden="true"></div>

    <aside id="module-navigation" class="module-sidebar" :class="{ 'is-open': navigationOpen }" aria-label="Navegación de {{ $moduleName }}">
        <a class="module-sidebar-brand" href="{{ $moduleHome }}">
            <span class="module-sidebar-mark"><x-portal.module-icon :d="$icon" :size="27" /></span>
            <span><strong>{{ $moduleName }}</strong><small>Ingeniería Informática · UNT</small></span>
        </a>

        <nav class="module-sidebar-nav" aria-label="Secciones del módulo">
            @if ($isStudentTracking)
                <a href="{{ route('seguimiento-estudiante.index') }}" @if(request()->routeIs('seguimiento-estudiante.index', 'seguimiento-estudiante.expediente')) aria-current="page" @endif><x-portal.module-icon d="M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6" :size="19" /><span>Inicio y expedientes</span></a>
                <a href="{{ route('seguimiento-estudiante.avisos.index') }}" @if(request()->routeIs('seguimiento-estudiante.avisos.*')) aria-current="page" @endif><x-portal.module-icon d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" :size="19" /><span>Avisos de tutoría</span></a>
                <a href="{{ route('seguimiento-estudiante.nivelacion.ingreso') }}" @if(request()->routeIs('seguimiento-estudiante.nivelacion.ingreso')) aria-current="page" @endif><x-portal.module-icon d="M4 19.5V5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2.5M8 7h6M8 11h6" :size="19" /><span>Ingreso y nivelación</span></a>
                @can('seguimiento-estudiante.nivelacion.agenda-docente')
                    <a href="{{ route('seguimiento-estudiante.nivelacion.agenda-docente') }}" @if(request()->routeIs('seguimiento-estudiante.nivelacion.agenda-docente')) aria-current="page" @endif><x-portal.module-icon d="M4 5h16v16H4zM8 3v4M16 3v4M4 10h16M8 14h3M8 18h5" :size="19" /><span>Sesiones de nivelación</span></a>
                @endcan
                @can('seguimiento-estudiante.tutoria.asignar')
                    <a href="{{ route('seguimiento-estudiante.asignaciones.index') }}" @if(request()->routeIs('seguimiento-estudiante.asignaciones.*')) aria-current="page" @endif><x-portal.module-icon d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8M19 8v6M16 11h6" :size="19" /><span>Asignaciones</span></a>
                @endcan
                @if (Auth::user()->can('seguimiento-estudiante.tutoria.view') && Auth::user()->can('seguimiento-estudiante.plan-tutoria.editar'))
                    <a href="{{ route('seguimiento-estudiante.planes.index') }}" @if(request()->routeIs('seguimiento-estudiante.planes.index', 'seguimiento-estudiante.planes.mostrar')) aria-current="page" @endif><x-portal.module-icon d="M4 5h16v14H4zM8 9h8M8 13h6" :size="19" /><span>Planes de tutoría</span></a>
                @endif
                @can('seguimiento-estudiante.plan-tutoria.revisar')
                    <a href="{{ route('seguimiento-estudiante.planes.coordinacion') }}" @if(request()->routeIs('seguimiento-estudiante.planes.coordinacion', 'seguimiento-estudiante.planes.presentados')) aria-current="page" @endif><x-portal.module-icon d="m5 12 4 4L19 6M5 6h5M5 18h5" :size="19" /><span>Revisar aportes</span></a>
                @endcan
                @canany(['seguimiento-estudiante.plan-general.publicar', 'seguimiento-estudiante.tutoria.view'])
                    <a href="{{ route('seguimiento-estudiante.plan-general.index') }}" @if(request()->routeIs('seguimiento-estudiante.plan-general.*')) aria-current="page" @endif><x-portal.module-icon d="M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h6" :size="19" /><span>Plan general</span></a>
                @endcanany
                @can('seguimiento-estudiante.secretaria.lotes')
                    <a href="{{ route('seguimiento-estudiante.secretaria.lotes.index') }}" @if(request()->routeIs('seguimiento-estudiante.secretaria.lotes.*')) aria-current="page" @endif><x-portal.module-icon d="M4 7h16M6 3h12l2 4v14H4V7zM9 11h6" :size="19" /><span>Lotes de Secretaría</span></a>
                @endcan
                @can('seguimiento-estudiante.secretaria.prevalidar')
                    <a href="{{ route('seguimiento-estudiante.secretaria.recepcion') }}" @if(request()->routeIs('seguimiento-estudiante.secretaria.recepcion')) aria-current="page" @endif><x-portal.module-icon d="M12 3v12M7 10l5 5 5-5M5 21h14" :size="19" /><span>Recepción CSV</span></a>
                @endcan
                @can('seguimiento-estudiante.nivelacion.documentos')
                    <a href="{{ route('seguimiento-estudiante.nivelacion.documentos') }}" @if(request()->routeIs('seguimiento-estudiante.nivelacion.documentos')) aria-current="page" @endif><x-portal.module-icon d="M6 3h9l3 3v15H6zM14 3v4h4" :size="19" /><span>Documentos</span></a>
                @endcan
            @else
                <a href="{{ route('gestion-horarios.index') }}" @if(request()->routeIs('gestion-horarios.index')) aria-current="page" @endif><x-portal.module-icon d="M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6" :size="19" /><span>Inicio</span></a>
                <a href="{{ route('gestion-horarios.consulta-publicados') }}" @if(request()->routeIs('gestion-horarios.consulta-publicados*', 'gestion-horarios.publicados', 'gestion-horarios.semana-publicada')) aria-current="page" @endif><x-portal.module-icon d="M4 5h16v16H4zM8 3v4M16 3v4M4 10h16" :size="19" /><span>Horarios publicados</span></a>
                <a href="{{ route('gestion-horarios.panel') }}" @if(request()->routeIs('gestion-horarios.panel')) aria-current="page" @endif><x-portal.module-icon d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" :size="19" /><span>Panel de ambientes</span></a>
                @if (Auth::user()->hasRole('profesor', 'web'))
                    <a href="{{ route('gestion-horarios.mi-horario') }}" @if(request()->routeIs('gestion-horarios.mi-horario')) aria-current="page" @endif><x-portal.module-icon d="M5 5h14v16H5zM8 3v4M16 3v4M8 12h3M8 16h6" :size="19" /><span>Mi horario</span></a>
                    <a href="{{ route('gestion-horarios.mi-disponibilidad') }}" @if(request()->routeIs('gestion-horarios.mi-disponibilidad')) aria-current="page" @endif><x-portal.module-icon d="M12 8v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0" :size="19" /><span>Mi disponibilidad</span></a>
                @endif
                {{-- Sin adscripción a una escuela no se enlazan las pantallas administrativas. --}}
                @if (Auth::user()->can('gestion-horarios.view') && (new \App\Modules\GestionHorarios\Services\AmbitoConsultaAdministrativa)->escuelas(Auth::user()) !== [])
                    <span class="module-sidebar-heading">Administración</span>
                    <a href="{{ route('gestion-horarios.administracion') }}" @if(request()->routeIs('gestion-horarios.administracion')) aria-current="page" @endif><x-portal.module-icon d="M4 4h16v16H4zM4 9h16M9 9v11" :size="19" /><span>Espacio de trabajo</span></a>
                    <a href="{{ route('gestion-horarios.oferta') }}" @if(request()->routeIs('gestion-horarios.oferta')) aria-current="page" @endif><x-portal.module-icon d="M4 19h16M6 16V8l6-4 6 4v8M9 12h6" :size="19" /><span>Oferta académica</span></a>
                    <a href="{{ route('gestion-horarios.secciones') }}" @if(request()->routeIs('gestion-horarios.secciones')) aria-current="page" @endif><x-portal.module-icon d="M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01" :size="19" /><span>Secciones</span></a>
                    <a href="{{ route('gestion-horarios.asignacion-docente') }}" @if(request()->routeIs('gestion-horarios.asignacion-docente')) aria-current="page" @endif><x-portal.module-icon d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8M19 8v6M16 11h6" :size="19" /><span>Asignación docente</span></a>
                    <a href="{{ route('gestion-horarios.ambientes') }}" @if(request()->routeIs('gestion-horarios.ambientes')) aria-current="page" @endif><x-portal.module-icon d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5" :size="19" /><span>Ambientes</span></a>
                    <a href="{{ route('gestion-horarios.restricciones') }}" @if(request()->routeIs('gestion-horarios.restricciones')) aria-current="page" @endif><x-portal.module-icon d="M12 3 3 20h18L12 3zM12 9v4M12 17h.01" :size="19" /><span>Restricciones</span></a>
                    <a href="{{ route('gestion-horarios.preparacion') }}" @if(request()->routeIs('gestion-horarios.preparacion', 'gestion-horarios.borradores-qa', 'gestion-horarios.horarios')) aria-current="page" @endif><x-portal.module-icon d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1" :size="19" /><span>Generación</span></a>
                    <a href="{{ route('gestion-horarios.revisiones') }}" @if(request()->routeIs('gestion-horarios.revisiones', 'gestion-horarios.revision-trabajo-qa')) aria-current="page" @endif><x-portal.module-icon d="m5 12 4 4L19 6" :size="19" /><span>Revisión</span></a>
                @endif
            @endif
        </nav>

        <div class="module-sidebar-footer">
            <a href="{{ route('dashboard') }}"><x-portal.module-icon d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" :size="19" /><span>Cambiar de módulo</span></a>
            <a href="{{ route('profile.edit') }}"><x-portal.module-icon d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0" :size="19" /><span>Mi perfil</span></a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button type="submit"><x-portal.module-icon d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11" :size="19" /><span>Cerrar sesión</span></button>
            </form>
            <small>Universidad Nacional de Trujillo</small>
        </div>
    </aside>

    <div class="module-workspace-main">
        <header class="module-topbar">
            <button class="module-menu-button" type="button" @click="navigationOpen = true" :aria-expanded="navigationOpen.toString()" aria-controls="module-navigation" aria-label="Abrir navegación">
                <x-portal.module-icon d="M4 7h16M4 12h16M4 17h16" :size="21" />
            </button>
            <nav class="module-breadcrumb" aria-label="Ruta principal"><a href="{{ route('dashboard') }}">Portal</a><span aria-hidden="true">/</span><strong>{{ $moduleName }}</strong></nav>
            <button class="module-theme-button" type="button" @click="dark = window.portalToggleTheme()" :aria-label="dark ? 'Usar tema claro' : 'Usar tema oscuro'" :aria-pressed="dark.toString()">
                <svg x-show="!dark" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>
                <svg x-cloak x-show="dark" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15.2A8.5 8.5 0 0 1 8.8 4 8.5 8.5 0 1 0 20 15.2z"/></svg>
            </button>
            <a class="module-user" href="{{ route('profile.edit') }}">
                <span class="module-user-avatar" aria-hidden="true">{{ $initials }}</span>
                <span><strong>{{ Auth::user()->name }}</strong><small>{{ $roleLabel }}</small></span>
            </a>
        </header>

        @isset($header)
            <header class="module-page-heading">
                <div>{{ $header }}</div>
                <p>{{ $moduleSubtitle }}</p>
            </header>
        @endisset

        <main id="contenido" class="module-content" tabindex="-1">
            {{ $slot }}
        </main>
    </div>
</div>
