{{-- Tabla interactiva de casos. Variables: $cases, $ciclos, $motivos, $estados, $manage --}}
<div data-table>
  <div class="filters">
    <div class="f grow"><label for="fq">Buscar</label><input type="text" id="fq" data-filter="q" placeholder="Nombre, código o curso"></div>
    <div class="f"><label for="fc">Ciclo</label>
      <select id="fc" data-filter="ciclo"><option value="">Todos los ciclos</option>@foreach($ciclos as $c)<option value="{{ $c }}">Ciclo {{ $c }}</option>@endforeach</select></div>
    <div class="f"><label for="fm">Motivo de repitencia</label>
      <select id="fm" data-filter="motivo"><option value="">Todos los motivos</option>@foreach($motivos as $m)<option>{{ $m }}</option>@endforeach</select></div>
    <button class="btn ghost" data-reset type="button"><svg class="i sm"><use href="#i-refresh"/></svg>Restablecer</button>
  </div>
  <div class="filters" style="padding-top:0">
    <div class="seg-group" role="group" aria-label="Estado">
      <button type="button" class="on" data-chip="">Todos</button>
      @foreach($estados as $e)<button type="button" data-chip="{{ $e }}">{{ $e }}</button>@endforeach
    </div>
  </div>
  <div class="tbl-wrap">
    <table>
      <thead><tr>
        <th class="sort" data-sort="nombre">Alumno</th>
        <th class="sort" data-sort="curso">Curso repetido</th>
        <th class="sort" data-sort="veces">Matrícula</th>
        <th>Motivo</th>
        <th class="sort" data-sort="estado">Estado</th>
        <th style="text-align:right">Acción</th>
      </tr></thead>
      <tbody>
      @foreach($cases as $c)
        <tr data-row data-search="{{ $c['nombre'] }} {{ $c['codigo'] }} {{ $c['curso'] }}" data-nombre="{{ $c['nombre'] }}" data-curso="{{ $c['curso'] }}"
            data-ciclo="{{ $c['ciclo'] }}" data-veces="{{ $c['veces'] }}" data-motivo="{{ $c['motivo'] }}" data-estado="{{ $c['estado'] }}">
          <td><div class="person"><span class="avatar">{{ collect(explode(' ', $c['nombre']))->take(2)->map(fn($p)=>mb_substr($p,0,1))->implode('') }}</span>
            <div><b>{{ $c['nombre'] }}</b><span>{{ $c['codigo'] }} · Ciclo {{ $c['ciclo'] }}</span></div></div></td>
          <td>{{ $c['curso'] }}<div class="small muted">Grupo {{ $c['grupo'] }} · {{ $c['periodo'] }}</div></td>
          <td class="nowrap"><span class="pips" aria-hidden="true">@for($i=1;$i<=3;$i++)<i class="{{ $i <= $c['veces'] ? 'on' : '' }}"></i>@endfor</span>{{ $c['veces'] }}.ª vez
            @if($c['veces'] >= 3)<div class="small" style="color:var(--terra-ink)">Última oportunidad</div>@endif</td>
          <td>
            <select data-patch="motivo" data-url="{{ route('casos.update', $c['id']) }}" aria-label="Motivo" style="min-width:170px;padding:6px 10px;font-size:13px">
              @foreach($motivos as $m)<option @selected($m === $c['motivo'])>{{ $m }}</option>@endforeach
            </select></td>
          <td><span class="stwrap {{ $estadoCls[$c['estado']] }}">
            <select class="statesel {{ $estadoCls[$c['estado']] }}" data-patch="estado" data-url="{{ route('casos.update', $c['id']) }}" aria-label="Estado">
              @foreach($estados as $e)<option @selected($e === $c['estado'])>{{ $e }}</option>@endforeach
            </select></span></td>
          <td style="text-align:right;white-space:nowrap">
            <a class="btn ghost sm" href="{{ route('bitacora', [$c['codigo'], 'caso' => $c['id']]) }}">Ver bitácora <svg class="i sm"><use href="#i-arrow-right"/></svg></a>
            @if($manage)
            <form method="POST" action="{{ route('casos.destroy', $c['id']) }}" style="display:inline" data-confirm-title="¿Eliminar este caso?"
                  data-confirm="Se eliminará a {{ $c['nombre'] }} de {{ $c['curso'] }} junto con todas sus entradas de bitácora. Esta acción no se puede deshacer.">
              @csrf @method('DELETE')
              <button class="btn ghost sm" title="Eliminar caso" aria-label="Eliminar caso"><svg class="i sm"><use href="#i-trash"/></svg></button>
            </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
    <div class="empty-state" data-empty hidden>Ningún caso coincide con los filtros.</div>
  </div>
</div>
