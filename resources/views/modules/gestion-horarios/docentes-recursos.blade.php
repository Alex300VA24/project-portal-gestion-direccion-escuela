<div class="quality-page gh-ui gh-interface-page" x-data="{buscar:''}">
@include('modules.gestion-horarios.ui-estilos')
@include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Docentes', 'icono' => 'teachers', 'grupoRuta' => 'gestion-horarios.recursos', 'grupoNombre' => 'Recursos académicos'])

<div class="gh-ui-actions" style="margin:1rem 0"><input type="search" x-model="buscar" placeholder="Buscar docente"><button class="institutional-primary" wire:click="nuevo">+ Nuevo docente</button></div>
@if($mensaje)<p role="status">{{ $mensaje }}</p>@endif
@if($docentes->isEmpty())<div class="quality-empty"><h2>No hay docentes registrados</h2><p>Registre un docente para comenzar.</p></div>@else
<div class="quality-table-wrap"><table class="quality-table"><thead><tr><th>Docente</th><th>Código institucional</th><th>Estado</th></tr></thead><tbody>
@foreach($docentes as $d)<tr wire:key="doc-{{ $d->id_docente }}" data-busqueda="{{ mb_strtolower($d->nombres.' '.$d->apellido_paterno.' '.$d->apellido_materno.' '.$d->codigo_docente) }}" x-show="$el.dataset.busqueda.includes(buscar.toLowerCase().trim())"><td>{{ $d->nombres }} {{ $d->apellido_paterno }} {{ $d->apellido_materno }}</td><td>{{ $d->codigo_docente }}</td><td>{{ $d->estado }}</td></tr>@endforeach
</tbody></table></div>
@endif
@if($formulario)<dialog x-data="{}" x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelar()" style="width:min(36rem,95vw);padding:1.5rem;margin:auto"><form wire:submit="guardar"><h2>Registrar docente</h2>@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;margin:1rem 0">
@foreach(['documento'=>'DNI','codigo'=>'Código institucional','nombres'=>'Nombres','paterno'=>'Apellido paterno','materno'=>'Apellido materno'] as $campo=>$label)<label style="display:grid;gap:.3rem">{{ $label }}<input wire:model="{{ $campo }}" @required($campo!=='materno')></label>@endforeach
<label style="display:grid">Sexo<select wire:model="sexo" required><option value="">Seleccione</option><option value="M">M</option><option value="F">F</option></select></label>
<label style="display:grid;grid-column:1/-1">Departamento<select wire:model="departamento" required><option value="">Seleccione</option>@foreach($departamentos as $d)<option value="{{ $d->id_departamento }}">{{ $d->nombre }}</option>@endforeach</select></label></div>
<div class="gh-ui-actions"><button type="button" class="institutional-secondary" wire:click="cancelar">Cancelar</button><button type="submit" class="institutional-primary" wire:loading.attr="disabled">Registrar</button></div></form></dialog>@endif
</div>
