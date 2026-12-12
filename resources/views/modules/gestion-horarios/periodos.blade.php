<div class="quality-page gh-ui gh-interface-page">
    @include('modules.gestion-horarios.ui-estilos')
    @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Periodos académicos', 'icono' => 'period'])
    @if ($error)
        <div class="quality-alert" role="alert">No se pudieron consultar los periodos.</div>
    @else
        <div style="display:flex;gap:1rem;align-items:end;flex-wrap:wrap;margin-bottom:1rem">
            <label>Buscar periodo<input class="quality-select" type="search" wire:model.live.debounce.400ms="buscar" maxlength="80" placeholder="2027-I"></label>
            <label>Estado<input class="quality-select" type="search" wire:model.live.debounce.400ms="estado" maxlength="30" placeholder="Todos los estados"></label>
            <button type="button" class="institutional-primary" wire:click="nuevo">Nuevo periodo</button>
        </div>
        @if ($aviso)<p role="status">{{ $aviso }}</p>@endif
        @if ($formulario)
            <form class="quality-panel" style="padding:1rem;margin-bottom:1rem" wire:submit="guardar">
                <h2>{{ $editando ? 'Editar fechas' : 'Nuevo periodo' }}</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:1rem">
                    @if (!$editando)
                        <label>Año<input class="quality-select" type="number" min="2000" max="9999" wire:model="anio" required></label>
                        <label>Semestre<select class="quality-select" wire:model="tipo"><option value="0">0 · Verano</option><option value="I">I</option><option value="II">II</option></select></label>
                    @endif
                    <label style="display:grid;gap:.4rem">Fecha de inicio<input class="quality-select" type="date" wire:model.live="inicio" required></label>
                    <label style="display:grid;gap:.4rem">Fecha de fin<input class="quality-select" type="date" wire:model.live="fin" required></label>
                </div>
                @if ($editando)
                    <label style="display:grid;gap:.4rem;margin-top:1rem">Motivo (opcional)<textarea class="quality-select" wire:model.live.debounce.500ms="motivo" rows="2" maxlength="500"></textarea></label>
                    @if ($advertencia !== '')
                        <p role="alert" class="quality-alert">{{ $advertencia }}</p>
                        <label style="display:flex;align-items:center;gap:.5rem"><input type="checkbox" wire:model="confirmarCambio"> Confirmar cambio de fechas</label>
                    @endif
                @endif
                @foreach ($errors->all() as $mensaje)<p class="quality-alert" role="alert">{{ $mensaje }}</p>@endforeach
                <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:1rem">
                    <button type="button" class="quality-open-link" wire:click="cancelar">Cancelar</button>
                    <button type="submit" class="institutional-primary" wire:loading.attr="disabled" wire:target="guardar">Guardar</button>
                </div>
            </form>
        @endif
        <section class="quality-panel" style="overflow-x:auto">
            <table style="width:100%;min-width:620px;text-align:left">
                <thead><tr><th>Periodo</th><th>Inicio</th><th>Fin</th><th>Semanas</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                @forelse ($periodos as $p)
                    <tr wire:key="periodo-{{ $p->id_periodo }}">
                        <td class="quality-code">{{ $p->codigo }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($p->fecha_inicio)->format('d/m/Y') }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($p->fecha_fin)->format('d/m/Y') }}</td>
                        <td>{{ $p->numero_semanas }}</td><td>{{ $p->estado }}</td>
                        <td>
                                <button type="button" class="quality-open-link" wire:click="editar({{ $p->id_periodo }})">Editar</button>
                            <button type="button" class="quality-open-link" wire:click="seleccionar({{ $p->id_periodo }})" @disabled((int)session('gestion_horarios.periodo_seleccionado') === (int)$p->id_periodo)>{{ (int)session('gestion_horarios.periodo_seleccionado') === (int)$p->id_periodo ? 'Seleccionado' : 'Seleccionar' }}</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No se encontraron periodos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
        @if ($detallePeriodo)
            @livewire(\App\Modules\GestionHorarios\Livewire\DocentesPorSede::class,['periodo'=>(int)$detallePeriodo->id_periodo,'integrado'=>true,'soloCalendario'=>true],key('calendario-periodo-'.$detallePeriodo->id_periodo))
            <div style="margin-top:1rem"><a class="quality-open-link" href="{{ route('gestion-horarios.oferta', ['periodo'=>$detallePeriodo->id_periodo]) }}">Ver oferta de {{ $detallePeriodo->codigo }}</a></div>
        @endif
    @endif
</div>
