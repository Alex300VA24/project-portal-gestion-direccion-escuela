@unless ($ocultarRuta ?? false)
<nav class="gh-admin-breadcrumb" aria-label="Ruta actual"><a href="{{ route('dashboard') }}">Portal</a> / <a href="{{ route('gestion-horarios.administracion') }}">Gestión de Horarios Académicos</a> / <span aria-current="page">{{ $subtitulo ?? $titulo }}</span></nav>
@endunless
<x-page-header :title="($titulo)" class="gh-admin-heading">
    <x-slot:beforeTitle>
        <span class="quality-eyebrow">Gestión de Horarios Académicos</span>
    </x-slot:beforeTitle>
    @if (!empty($subtitulo))<h2>{{ $subtitulo }}</h2>@endif
    <p>{{ $descripcion }}</p>
</x-page-header>
