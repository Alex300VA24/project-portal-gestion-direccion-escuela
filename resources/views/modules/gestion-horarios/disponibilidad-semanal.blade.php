<section class="quality-panel gh-disponibilidad" aria-label="Editor de disponibilidad semanal">
    <style>
        .gh-disponibilidad [data-gh-selection] { user-select:none; -webkit-user-select:none; }
        .gh-disponibilidad .gh-disponibilidad__tabla td { height:auto; }
        .gh-disponibilidad .gh-disponibilidad__receso td { background:#f0f2f5; color:#475569; font-size:.75rem; }
        .gh-disponibilidad .gh-disponibilidad__sr { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); white-space:nowrap; border:0; }
        .gh-disponibilidad .gh-disponibilidad__tabla { width:100%; min-width:580px; table-layout:fixed; text-align:center; }
        .gh-disponibilidad .gh-disponibilidad__tabla :is(th,td) { padding:.2rem .35rem; text-align:center; vertical-align:middle; }
        .gh-disponibilidad .gh-disponibilidad__tabla th:first-child { width:108px; white-space:nowrap; }
        .gh-disponibilidad .gh-disponibilidad__tabla th[data-sede="valle"] { background:#fff0cf; color:#70460c; }
        .gh-disponibilidad .gh-disponibilidad__celda { position:relative; display:block; min-height:28px; background:#f0f2f5; border:1px solid #dfe3ea; border-radius:4px; cursor:pointer; }
        .gh-disponibilidad .gh-disponibilidad__celda:has(input:checked) { background:#76c69a; border-color:#438c65; }
        .gh-disponibilidad .gh-disponibilidad__celda[data-sede="valle"]:has(input:checked) { background:#f5c66b; border-color:#b78026; }
        .gh-disponibilidad .gh-disponibilidad__celda:has(input:focus-visible) { outline:3px solid var(--quality-focus,#f2a900); outline-offset:1px; }
        .gh-disponibilidad .gh-disponibilidad__celda input { position:absolute; inset:0; width:100%; height:100%; margin:0; opacity:0; cursor:pointer; }
        .gh-disponibilidad .gh-disponibilidad__leyenda { display:flex; flex-wrap:wrap; gap:.9rem; font-size:.8rem; }
        .gh-disponibilidad .gh-disponibilidad__leyenda span { display:inline-flex; align-items:center; gap:.35rem; }
        .gh-disponibilidad .gh-disponibilidad__muestra { display:inline-block; width:14px; height:14px; border-radius:3px; border:1px solid #dfe3ea; background:#f0f2f5; }
        .gh-disponibilidad .gh-disponibilidad__muestra[data-estado="trujillo"] { background:#76c69a; border-color:#438c65; }
        .gh-disponibilidad .gh-disponibilidad__muestra[data-estado="valle"] { background:#f5c66b; border-color:#b78026; }
    </style>
    @error('configuracion')<p class="quality-alert" role="alert">{{ $message }}</p>@enderror
    @if($mensaje)<p role="status">{{ $mensaje }}</p>@endif
    @if(! $tieneAsignaciones)
        <h3>Disponibilidad</h3>
        <p>Sin cursos asignados.</p>
    @elseif($bloques->isEmpty())
        <p>No hay bloques horarios registrados para este periodo.</p>
    @else
        @if($habilitado)
            <label for="dia-valle-{{ $this->getId() }}">Día de clases en Valle Jequetepeque</label>
            <select id="dia-valle-{{ $this->getId() }}" class="quality-select" wire:model.live="dia">
                <option value="">Pendiente de configuración</option>
                @foreach($dias as $d)<option value="{{ $d }}">{{ strtr(ucfirst(mb_strtolower($d)), ['Miercoles' => 'Miércoles', 'Sabado' => 'Sábado']) }}</option>@endforeach
            </select>
        @endif
        <h3>Disponibilidad semanal</h3>
        @if($bloques->contains(fn($b) => (strtotime($b->hora_fin) - strtotime($b->hora_inicio)) !== 3600))
            <p class="gh-ui-note">Este periodo utiliza bloques de duración histórica. Para planificar con bloques de 60 minutos, seleccione un periodo compatible.</p>
        @endif
        @if(collect($trujillo)->contains(fn($clave) => !in_array(explode(':', $clave, 2)[1], $dias, true)))
            <p>Se conservan las franjas anteriores de días fuera del calendario vigente.</p>
        @endif
        @if($habilitado && $dia !== '')
            <p><strong>Bloqueado por sede</strong>: Trujillo el {{ mb_strtolower($dia) }}.</p>
        @endif
        <div data-gh-selection wire:key="semana-{{ $docente }}-{{ $periodo }}-{{ $dia }}">
            <p>Haga clic o arrastre sobre los bloques disponibles.</p>
            <div class="quality-table-wrap" style="overflow-x:auto" tabindex="0" role="region" aria-label="Horario semanal de disponibilidad">
                <table class="quality-table gh-disponibilidad__tabla">
                    <caption class="gh-disponibilidad__sr">Disponibilidad semanal por día y bloque horario</caption>
                    <thead><tr><th scope="col">Hora</th>
                        @foreach($dias as $d)
                            @php($esValle = $habilitado && $d === $dia)
                            <th scope="col" data-sede="{{ $esValle ? 'valle' : 'trujillo' }}">{{ strtr(ucfirst(mb_strtolower($d)), ['Miercoles' => 'Miércoles', 'Sabado' => 'Sábado']) }}@if($esValle)<br><small>Valle</small>@elseif($habilitado)<br><small>Trujillo</small>@endif</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach($bloques as $b)
                            @if(substr($b->hora_inicio, 0, 5) === '14:00' && $loop->index > 0 && substr($bloques[$loop->index - 1]->hora_fin, 0, 5) === '13:00')
                                <tr class="gh-disponibilidad__receso"><th scope="row">13:00–14:00</th><td colspan="{{ count($dias) }}">Sin clases</td></tr>
                            @endif
                            <tr wire:key="semana-bloque-{{ $b->id_bloque }}">
                                <th scope="row">{{ substr($b->hora_inicio, 0, 5) }}–{{ substr($b->hora_fin, 0, 5) }}</th>
                                @foreach($dias as $d)
                                    @php($esValle = $habilitado && $d === $dia)
                                    <td data-gh-cell wire:key="semana-celda-{{ $b->id_bloque }}-{{ $d }}-{{ $esValle ? 'valle' : 'trujillo' }}">
                                        <label class="gh-disponibilidad__celda" data-sede="{{ $esValle ? 'valle' : 'trujillo' }}">
                                            <input type="checkbox" data-gh-item wire:model="{{ $esValle ? 'valle' : 'trujillo' }}" value="{{ $b->id_bloque }}:{{ $d }}" aria-label="{{ $esValle ? 'Valle Jequetepeque' : 'Trujillo' }} {{ $d }} {{ substr($b->hora_inicio, 0, 5) }}–{{ substr($b->hora_fin, 0, 5) }}">
                                        </label>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="gh-disponibilidad__leyenda">
                <span><i class="gh-disponibilidad__muestra" data-estado="trujillo" aria-hidden="true"></i> {{ $habilitado ? 'Trujillo' : 'Disponible' }}</span>
                @if($habilitado)
                    <span><i class="gh-disponibilidad__muestra" data-estado="valle" aria-hidden="true"></i> Valle Jequetepeque</span>
                @endif
                <span><i class="gh-disponibilidad__muestra" aria-hidden="true"></i> No disponible</span>
            </p>
        </div>
        <div class="gh-ui-actions">
            <button type="button" class="institutional-primary" wire:click="guardar" wire:loading.attr="disabled">Guardar cambios</button>
            <button type="button" class="institutional-secondary" wire:click="cargar" wire:loading.attr="disabled">Descartar</button>
        </div>
        <p wire:loading role="status">Actualizando…</p>
    @endif
</section>
