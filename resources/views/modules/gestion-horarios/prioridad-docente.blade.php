<div class="quality-page gh-ui gh-interface-page">
    @include('modules.gestion-horarios.ui-estilos')
    @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Cola docente', 'icono' => 'queue', 'grupoRuta' => 'gestion-horarios.recursos', 'grupoNombre' => 'Recursos acadÃ©micos'])

    <p class="gh-ui-note">El orden se conserva y se utiliza como preferencia durante la generaciÃ³n institucional. No reemplaza las restricciones obligatorias.</p>
    @if (!$disponible)
        <div class="quality-empty"><h2>ConfiguraciÃ³n no instalada</h2><p>Ejecute las migraciones de GestiÃ³n de Horarios y recargue esta pantalla.</p></div>
    @else
        <div class="gh-ui-metrics"><div class="gh-ui-metric"><strong>{{ count($orden) }}</strong><small>En cola</small></div><div class="gh-ui-metric"><strong>{{ $candidatos->count() }}</strong><small>Sin prioridad</small></div><div class="gh-ui-metric"><strong>{{ $version }}</strong><small>VersiÃ³n guardada</small></div></div>
        @if ($mensaje)<p class="gh-ui-success" role="status">{{ $mensaje }}</p>@endif
        @if ($cambioRemoto)<p class="quality-alert" role="alert">La cola o el catÃ¡logo cambiÃ³. Recargue para continuar; se perderÃ¡ el borrador.</p>@endif
        @foreach ($errors->all() as $error)<p class="quality-alert" role="alert">{{ $error }}</p>@endforeach
        <section class="quality-panel" style="padding:1.25rem;margin-top:1rem">
            <h2>Orden de atenciÃ³n</h2><button type="button" class="institutional-secondary" wire:click="cargarReferencia" @disabled($cambioRemoto || $modificado)>Cargar orden de referencia (23 docentes)</button><p>La primera posiciÃ³n tiene mayor prioridad. Seleccione docentes del catÃ¡logo institucional.</p>
            <form wire:submit="agregar" class="gh-ui-context"><label>Agregar docente<select class="quality-select" wire:model="candidato"><option value="">Seleccione un docente</option>@foreach ($candidatos as $d)<option value="{{ $d->id_docente }}">{{ $d->nombres }} {{ $d->apellido_paterno }} {{ $d->apellido_materno }}</option>@endforeach</select></label><button class="institutional-primary" type="submit" wire:loading.attr="disabled" @disabled($cambioRemoto)>Agregar</button></form>
            @if(empty($orden))<div class="quality-empty"><p>No hay docentes priorizados. Agregue los docentes en el orden deseado.</p></div>@else
<div style="overflow-x:auto"><table style="width:100%;text-align:left"><thead><tr><th>PosiciÃ³n</th><th>Docente</th><th>Acciones</th></tr></thead><tbody>
            @foreach ($orden as $i => $id)
                @php($d = $docentes->get($id))
                <tr wire:key="prioridad-{{ $id }}"><td>{{ $i+1 }}</td><td>{{ $d ? trim($d->nombres.' '.$d->apellido_paterno.' '.$d->apellido_materno) : 'Docente no disponible' }}</td><td><div class="gh-ui-actions">
                    <button class="institutional-secondary" type="button" wire:click="mover({{ $id }}, -1)" wire:loading.attr="disabled" @disabled($i === 0 || $cambioRemoto) aria-label="Subir docente {{ $i+1 }}">â†‘ Subir</button>
                    <button class="institutional-secondary" type="button" wire:click="mover({{ $id }}, 1)" wire:loading.attr="disabled" @disabled($i === count($orden)-1 || $cambioRemoto) aria-label="Bajar docente {{ $i+1 }}">â†“ Bajar</button>
                    <button class="institutional-secondary" type="button" wire:click="quitar({{ $id }})" wire:loading.attr="disabled" @disabled($cambioRemoto)>Quitar</button></div></td></tr>
            @endforeach
            </tbody></table></div>
@endif
            <div class="gh-ui-actions"><button class="institutional-primary" type="button" wire:click="guardar" wire:loading.attr="disabled" @disabled($cambioRemoto || !$modificado)>Guardar orden</button><button class="institutional-secondary" type="button" wire:click="recargar" wire:confirm="Â¿Descartar el borrador y recargar?" wire:loading.attr="disabled">Recargar orden</button></div>
        </section>
    @endif
</div>