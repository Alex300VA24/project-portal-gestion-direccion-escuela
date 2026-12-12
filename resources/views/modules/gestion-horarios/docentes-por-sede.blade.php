<div class="quality-page gh-ui">

@include('modules.gestion-horarios.ui-estilos')

    @unless($integrado)<x-page-header title="Disponibilidad docente" />@endunless

@unless($integrado)
@include('modules.gestion-horarios.workspace-navegacion', ['workspaceEtapa' => 'preparacion', 'workspaceSub' => 'disponibilidad', 'workspacePeriodo' => $periodo])
@endunless


@if(!$migrado)
<p class="quality-alert" role="alert">La configuraciÃ³n por sedes requiere aplicar la migraciÃ³n del mÃ³dulo.</p>
@else

@unless($integrado)
    <label for="sedes-periodo">Periodo acadÃ©mico</label>
    <select id="sedes-periodo" class="quality-select" wire:model.live="periodo">
<option value="">Seleccione un periodo</option>
@foreach($periodos as $p)
<option value="{{ $p->id_periodo }}">{{ $p->codigo }}</option>
@endforeach
</select>

@endunless
@foreach($errors->all() as $error)
<p class="quality-alert" role="alert">{{ $error }}</p>
@endforeach


@if($mensaje)
<p role="status">{{ $mensaje }}</p>
@endif


@if($valido)

<section class="quality-panel" style="padding:1rem;box-sizing:border-box">
    <h2>Disponibilidad docente</h2>
    @if($docentes->isEmpty() && trim($buscar)==='')
        <div class="quality-empty"><h3>No hay docentes asignados</h3><p>Asigne docentes a las actividades del periodo para registrar su disponibilidad.</p></div>
    @else
        <label for="sedes-buscar" style="display:block;margin:.75rem 0 .3rem">Buscar docente</label>
        <input id="sedes-buscar" class="quality-select" style="width:min(100%,24rem);height:42px" type="search" wire:model.live.debounce.300ms="buscar">
        @if($docentes->isEmpty())<p class="quality-empty">No se encontraron docentes.</p>@else
        @php
            $formatoCarga = static function ($horas): string {
                $minutos = (int) round((float) $horas * 60);
                $resto = $minutos % 60;
                return intdiv($minutos, 60) . ' h' . ($resto ? ' ' . $resto . ' min' : '');
            };
        @endphp
        <div class="quality-table-wrap" style="margin-top:1rem"><table class="quality-table">
            <thead><tr><th>Docente</th><th>Trujillo</th><th>Valle Jequetepeque</th><th>Disponibilidad</th></tr></thead>
            <tbody>
            @foreach($docentes as $d)
                <tr wire:key="sede-docente-{{ $d->id_docente }}">
                    <td>{{ $d->nombres }} {{ $d->apellido_paterno }} {{ $d->apellido_materno }}
                    @if(isset($cargas[$d->id_docente]['SIN_SEDE']))<small style="display:block">{{ $formatoCarga($cargas[$d->id_docente]['SIN_SEDE']) }} sin sede</small>@endif</td>
                    <td>{{ $formatoCarga($cargas[$d->id_docente]['TRUJILLO'] ?? 0) }}</td>
                    <td>{{ $formatoCarga($cargas[$d->id_docente]['VALLE_JEQUETEPEQUE'] ?? 0) }}<small style="display:block">{{ $d->habilitado_valle ? ($d->dia_valle ?: 'DÃ­a pendiente') : 'No habilitado' }}</small></td>
                    <td><button type="button" class="institutional-secondary" wire:click="abrirDisponibilidad({{ (int)$d->id_docente }})" wire:loading.attr="disabled">Configurar</button></td>
                </tr>
            @endforeach
            </tbody></table></div>
        @endif
    @endif
</section>
@if(ctype_digit($docente) && ($actual = $docentes->firstWhere('id_docente',(int)$docente)))
    <section class="quality-panel" style="padding:1rem;box-sizing:border-box" wire:key="detalle-docente-{{ $docente }}">
        <h2>{{ $actual->nombres }} {{ $actual->apellido_paterno }} {{ $actual->apellido_materno }}</h2>
        <div class="gh-ui-actions" style="margin:.75rem 0">
            @if($actual->habilitado_valle)
                <button type="button" class="institutional-secondary" wire:click="cambiarValle({{ (int)$docente }},false)" wire:confirm="Â¿Retirar la habilitaciÃ³n y las franjas de Valle de este docente?" wire:loading.attr="disabled">Deshabilitar Valle</button>
            @else
                <button type="button" class="institutional-primary" wire:click="cambiarValle({{ (int)$docente }},true)" wire:loading.attr="disabled">Habilitar Valle</button>
            @endif
            <button type="button" class="institutional-secondary" wire:click="$set('docente','')">Cerrar</button>
        </div>
        @livewire(\App\Modules\GestionHorarios\Livewire\DisponibilidadSemanal::class, ['periodo'=>(int)$periodo,'docente'=>(int)$docente], key('disponibilidad-'.$periodo.'-'.$docente.'-'.($actual->version_configuracion??0)))
    </section>
@endif



@endif


@endif

</div>
