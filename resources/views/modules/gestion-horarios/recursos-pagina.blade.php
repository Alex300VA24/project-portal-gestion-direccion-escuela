<x-app-layout module="gestion-horarios">
<section class="quality-page gh-ui gh-interface-page">
@include('modules.gestion-horarios.ui-estilos')
@include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Recursos académicos', 'icono' => 'resources'])
<div class="gh-resource-grid">
@foreach(['docentes'=>['Docentes','Registro y consulta del catálogo institucional.','teachers'],'prioridad-docente'=>['Cola docente','Orden de prioridad para la generación de horarios.','queue'],'catalogo-ambientes'=>['Ambientes','Aulas y laboratorios de cada sede.','rooms']] as $ruta=>$item)
<a class="quality-panel gh-resource-card" href="{{ route('gestion-horarios.'.$ruta) }}"><h2>@include('modules.gestion-horarios.icono-interfaz',['icono'=>$item[2]]) {{ $item[0] }}</h2><p>{{ $item[1] }}</p></a>
@endforeach
</div>
</section>
</x-app-layout>
