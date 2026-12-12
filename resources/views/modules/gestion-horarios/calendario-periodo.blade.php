<section class="quality-panel" style="padding:1rem;margin:1rem 0">
<h2>Calendario académico</h2>
@if(!$valido)<p>Seleccione un periodo con calendario disponible.</p>@else
@foreach($errors->all() as $error)<p class="quality-alert" role="alert">{{ $error }}</p>@endforeach
@if($mensaje)<p role="status">{{ $mensaje }}</p>@endif
<p>Días lectivos</p>
<div style="display:flex;flex-wrap:wrap;gap:.6rem;margin:.6rem 0 1rem">
@foreach(['LUNES'=>'Lun','MARTES'=>'Mar','MIERCOLES'=>'Mié','JUEVES'=>'Jue','VIERNES'=>'Vie','SABADO'=>'Sáb'] as $codigo=>$nombre)
<label style="display:inline-flex;align-items:center;gap:.4rem;padding:.6rem;border:1px solid #cbd0d6;border-radius:6px"><input type="checkbox" wire:model="dias" value="{{ $codigo }}">{{ $nombre }}</label>
@endforeach
</div>
@if($bloques->isEmpty())<p class="quality-alert">Este periodo no tiene bloques académicos configurados.</p>@endif
<div style="display:flex;align-items:end;gap:1rem;flex-wrap:wrap">
@foreach(['recesoInicio'=>'Inicio del receso','recesoFin'=>'Fin del receso'] as $campo=>$etiqueta)
<label style="display:grid;gap:.4rem">{{ $etiqueta }}<select wire:model="{{ $campo }}" class="quality-select" style="height:42px;min-height:42px"><option value="">Seleccione hora</option>@for($h=7;$h<=20;$h++)<option value="{{ sprintf('%02d:00',$h) }}">{{ sprintf('%02d:00',$h) }}</option>@endfor</select></label>
@endforeach
<button type="button" class="institutional-primary" wire:click="guardarCalendario" wire:loading.attr="disabled" @disabled($bloques->isEmpty())>Guardar calendario</button>
</div>
<p style="margin-top:.75rem">Bloques registrados: {{ $bloques->count() }}. El receso debe quedar fuera de las horas de clase.</p>
@endif
</section>
