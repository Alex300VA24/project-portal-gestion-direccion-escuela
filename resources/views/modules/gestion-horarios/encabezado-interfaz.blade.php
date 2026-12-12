@include('modules.gestion-horarios.ruta-interfaz', ['actual'=>$titulo,'grupoRuta'=>$grupoRuta ?? null,'grupoNombre'=>$grupoNombre ?? null])
<header class="gh-interface-heading">
    <span class="gh-interface-heading-icon">@include('modules.gestion-horarios.icono-interfaz',['icono'=>$icono])</span>
    <h1>{{ $titulo }}</h1>
</header>
