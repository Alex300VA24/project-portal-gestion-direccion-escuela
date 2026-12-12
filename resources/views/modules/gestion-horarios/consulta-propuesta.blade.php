<x-app-layout module="gestion-horarios">
<div class="quality-page gh-ui" style="max-width:96rem;margin:auto;padding:1.5rem;min-width:0">

@include('modules.gestion-horarios.ui-estilos')

@include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Horarios publicados', 'icono' => 'published'])
<form method="get" class="gh-ui-context" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));align-items:end">
<label>Periodo<select class="quality-select" name="periodo" onchange="this.form.querySelectorAll('[name=ciclo],[name=seccion],[name=docente],[name=ambiente]').forEach(e=>e.value='');this.form.requestSubmit()">
@foreach($periodos as $p)
<option value="{{ $p->id_periodo }}" @selected((int)$periodo===(int)$p->id_periodo)>{{ $p->codigo }}</option>
@endforeach
</select>
</label>


<label>Sede<select class="quality-select" name="sede" aria-label="Sede" onchange="this.form.querySelectorAll('[name=seccion],[name=docente],[name=ambiente]').forEach(e=>e.value='');this.form.requestSubmit()">
@foreach(\App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES as $s=>$n)
<option value="{{ $s }}" @selected(($filtros['sede']??'')===$s)>{{ $n }}</option>
@endforeach
</select>
</label>


<label>Ciclo<select class="quality-select" name="ciclo" onchange="if(this.form.elements.seccion)this.form.elements.seccion.value='';this.form.requestSubmit()">
<option value="">Todos</option>
@foreach(range(1,10) as $c)
<option value="{{ $c }}" @selected((string)($filtros['ciclo']??'')===(string)$c)>{{ $c }}</option>
@endforeach
</select></label>

@if($propuesta)

<label>Sección<select class="quality-select" name="seccion">
<option value="">Todas</option>
@foreach($propuesta['entrada']['secciones'] as $s)

@if($s['sede_id']===($filtros['sede']??'') && (empty($filtros['ciclo']) || (int)$s['ciclo']===(int)$filtros['ciclo']))
<option value="{{ $s['id'] }}" @selected(($filtros['seccion']??'')===$s['id'])>{{ $s['nombre'] }} · {{ $s['etiqueta'] }}</option>
@endif

@endforeach
</select>
</label>
<label>Docente<select class="quality-select" name="docente">
<option value="">Todos</option>
@foreach($propuesta['entrada']['docentes'] as $d)
<option value="{{ $d['id'] }}" @selected(($filtros['docente']??'')==$d['id'])>{{ $d['nombre'] }}</option>
@endforeach
</select>
</label>
<label>Ambiente<select class="quality-select" name="ambiente">
<option value="">Todos</option>
@foreach($propuesta['entrada']['ambientes'] as $a)

@if($a['sede_id']===($filtros['sede']??''))
<option value="{{ $a['id'] }}" @selected(($filtros['ambiente']??'')==$a['id'])>{{ $a['codigo'] }} · {{ $a['nombre'] }}</option>
@endif

@endforeach
</select>
</label>

@endif

<button class="institutional-primary" type="submit">Consultar</button>
@if($datos && $datos['sesiones']->isNotEmpty())
<div class="gh-ui-actions"><button type="submit" name="descargar" value="pdf" aria-label="Exportar PDF">PDF</button><button type="submit" name="descargar" value="xlsx" aria-label="Exportar Excel">Excel</button></div>
@endif
</form>

@if($mensaje??false)
<p role="status">{{ $mensaje }}</p>
@elseif(!$datos||$datos['sesiones']->isEmpty())
<p class="quality-empty">No hay horarios publicados para esta selección.</p>
@else

<p>{{ \App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES[$filtros['sede']] }} · Versión {{ $propuesta['registro']->version }} · Publicado</p>
<div class="quality-table-wrap">
<table class="quality-table">
<thead>
<tr>
<th>Ciclo</th>
<th>Sección</th>
<th>Curso</th>
<th>Actividad</th>
<th>Día</th>
<th>Horario</th>
<th>Docente</th>
<th>Ambiente</th>
</tr>
</thead>
<tbody>
@foreach($datos['sesiones'] as $s)
<tr>
<td>{{ $s->ciclo }}</td>
<td>{{ $s->seccion }}</td>
<td>{{ $s->curso_nombre }}</td>
<td>{{ $s->tipo_actividad }} {{ $s->grupo_actividad }}</td>
<td>{{ $s->dia_semana }}</td>
<td>{{ substr($s->hora_inicio,0,5) }}–{{ substr($s->hora_fin,0,5) }}</td>
<td>{{ $s->docente }}</td>
<td>{{ $s->ambiente }}</td>
</tr>
@endforeach
</tbody>
</table>
</div>

@endif

</div>
</x-app-layout>
