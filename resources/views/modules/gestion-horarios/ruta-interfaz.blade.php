<nav class="gh-interface-breadcrumb" aria-label="Ruta actual">
    @auth <a href="{{ route('dashboard') }}">Portal</a><span aria-hidden="true">/</span> @endauth
    <a href="{{ route('gestion-horarios.index') }}">Gestión de Horarios Académicos</a><span aria-hidden="true">/</span>
    @if(!empty($grupoRuta))<a href="{{ route($grupoRuta) }}">{{ $grupoNombre }}</a><span aria-hidden="true">/</span>@endif
    <span aria-current="page">{{ $actual }}</span>
</nav>
