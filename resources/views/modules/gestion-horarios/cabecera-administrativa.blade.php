@unless ($ocultarRuta ?? false)
@include('modules.gestion-horarios.ruta-interfaz',['actual'=>$subtitulo ?? $titulo])
@endunless
<x-page-header :title="($titulo)" class="gh-admin-heading">
    <x-slot:beforeTitle>
        <span class="quality-eyebrow">Gestión de Horarios Académicos</span>
    </x-slot:beforeTitle>
    @if (!empty($subtitulo))<h2>{{ $subtitulo }}</h2>@endif
    <p>{{ $descripcion }}</p>
</x-page-header>
