<section id="catalogo-ambientes" class="quality-panel gh-catalogo" x-data="{ buscar: '' }">
    <style>
        .gh-catalogo {padding:1.25rem;margin-top:1rem}
        .gh-catalogo .cat-bar {display:grid;grid-template-columns:minmax(12rem,1fr) minmax(12rem,1.5fr) auto;gap:1rem;align-items:end}
        .gh-catalogo .cat-field {display:flex;flex-direction:column;gap:.35rem;min-width:0}
        .gh-catalogo .cat-field :is(input,select) {width:100%;margin:0;box-sizing:border-box}
        .gh-catalogo .cat-actions {display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;justify-content:flex-end}
        .gh-catalogo .cat-summary {margin:1rem 0;color:var(--gh-ui-muted)}
        .gh-catalogo .cat-empty {padding:2rem 1rem;text-align:center;border:1px dashed var(--gh-ui-border);border-radius:12px}
        .gh-catalogo dialog {width:min(34rem,calc(100vw - 2rem));padding:1.5rem;margin:auto}
        .gh-catalogo .cat-grid {display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin:1.2rem 0}
        .gh-catalogo .cat-wide {grid-column:1/-1}
        .gh-catalogo .cat-foot {border-top:1px solid var(--gh-ui-border);padding-top:1rem;margin-top:1rem}
        @@media(max-width:650px){.gh-catalogo .cat-bar,.gh-catalogo .cat-grid{grid-template-columns:1fr}.gh-catalogo .cat-actions{justify-content:flex-start}}
    </style>
    @if(!$disponible)
        <p role="alert">La configuración por sede requiere las migraciones de Gestión de Horarios.</p>
    @else
        <div class="cat-bar">
            <label class="cat-field">Sede<select wire:model.live="sede" wire:loading.attr="disabled" x-on:change="buscar = ''">@foreach(\App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES as $id=>$nombreSede)<option value="{{ $id }}">{{ $nombreSede }}</option>@endforeach</select></label>
            <label class="cat-field">Buscar ambiente<input type="search" x-model="buscar" placeholder="Nombre"></label>
            <button type="button" class="institutional-primary" wire:click="nuevo" wire:loading.attr="disabled">+ Nuevo ambiente</button>
        </div>
        <p class="cat-summary">{{ $ambientes->count() }} ambientes · {{ $ambientes->filter(fn($a)=>strtoupper($a->tipo)==='AULA' && strtoupper($a->estado)==='ACTIVO')->count() }} aulas activas · {{ $ambientes->filter(fn($a)=>in_array(strtoupper($a->tipo),['LAB','LABORATORIO'],true) && strtoupper($a->estado)==='ACTIVO')->count() }} laboratorios activos</p>
        @if($mensaje)<p role="status">{{ $mensaje }}</p>@endif
        @if($ambientes->isEmpty())
            <div class="cat-empty"><h3>No hay ambientes registrados</h3><p>Registre las aulas y laboratorios de esta sede.</p></div>
        @else
            <div class="quality-table-wrap"><table class="quality-table"><thead><tr><th>Nombre</th><th>Tipo</th><th>Capacidad</th><th>Estado</th><th>Acción</th></tr></thead><tbody>
                @foreach($ambientes as $a)
                    <tr wire:key="catalogo-{{ $a->id_ambiente }}" data-busqueda="{{ mb_strtolower($a->nombre) }}" x-show="$el.dataset.busqueda.includes(buscar.trim().toLowerCase())">
                        <td>{{ $a->nombre }}</td><td>{{ in_array(strtoupper($a->tipo),['LAB','LABORATORIO'],true)?'Laboratorio':(strtoupper($a->tipo)==='AULA'?'Aula':$a->tipo) }}</td><td>{{ $a->capacidad }}</td><td>{{ strtoupper($a->estado)==='ACTIVO'?'Activo':$a->estado }}</td>
                        <td>@if(in_array(strtoupper($a->tipo),['AULA','LAB','LABORATORIO'],true))<button type="button" class="institutional-secondary" wire:click="editar({{ $a->id_ambiente }})" wire:loading.attr="disabled">Editar</button>@endif</td>
                    </tr>
                @endforeach
            </tbody></table></div>
        @endif
        <div class="cat-foot"><button type="button" class="institutional-secondary" wire:click="buscarExistente" wire:loading.attr="disabled">Recuperar ambiente antiguo</button></div>
        @if($formulario)
            <dialog wire:key="ambiente-modal-{{ $sede }}-{{ $edicion ?? 'nuevo' }}-{{ (int)$buscandoExistente }}" x-data="{}" x-init="$el.showModal()" x-on:cancel.prevent="$wire.cancelar()" aria-labelledby="cat-modal-title">
                <form wire:submit="{{ $buscandoExistente ? 'recuperar' : 'guardar' }}">
                    <h2 id="cat-modal-title">{{ $buscandoExistente ? 'Recuperar ambiente antiguo' : ($regularizacion ? 'Confirmar sede' : ($edicion ? 'Editar ambiente' : 'Nuevo ambiente')) }}</h2>
                    <p>{{ \App\Modules\GestionHorarios\Services\PlanificacionSedes::SEDES[$sede] }}</p>
                    @foreach($errors->all() as $error)<p role="alert" class="quality-alert">{{ $error }}</p>@endforeach
                    <div class="cat-grid">
                        @if($buscandoExistente)<label class="cat-field cat-wide">Nombre del ambiente antiguo<input wire:model="codigo" maxlength="150" required autofocus></label>@endif
                        @unless($buscandoExistente)
                            <label class="cat-field">Tipo<select wire:model="tipo" @disabled($regularizacion)><option value="AULA">Aula</option><option value="LAB">Laboratorio</option></select></label>
                            <label class="cat-field cat-wide">Nombre<input wire:model="nombre" maxlength="150" required @readonly($regularizacion) placeholder="Ej. Aula 101"></label>
                            <label class="cat-field">Capacidad física<input type="number" min="1" max="10000" required wire:model="capacidad" @readonly($regularizacion)></label>
                            @if($edicion && !$regularizacion)<label class="cat-field">Estado<select wire:model.boolean="activo" @disabled($regularizacion)><option value="1">Activo</option><option value="0">Inactivo</option></select></label>@endif
                        @endunless
                    </div>
                    @if($regularizacion)<p>Confirme únicamente si el ambiente pertenece físicamente a esta sede.</p>@endif
                    <div class="cat-actions cat-foot">
                        <button type="button" class="institutional-secondary" wire:click="cancelar" wire:loading.attr="disabled">Cancelar</button>
                        <button type="submit" class="institutional-primary" wire:loading.attr="disabled">{{ $buscandoExistente ? 'Buscar ambiente' : ($regularizacion ? 'Confirmar sede' : 'Guardar ambiente') }}</button>
                    </div>
                </form>
            </dialog>
        @endif
    @endif
</section>
