{{-- Selector de periodo: conserva los demás filtros de la URL y persiste la elección en la sesión. --}}
@if (($periods ?? collect())->isNotEmpty())
    <form method="GET" class="quality-period-form">
        @foreach (request()->except(['periodo', 'page', 'requisitos', 'indicadores', 'oficiales', 'icacit', 'sineace']) as $name => $value)
            @if (is_scalar($value) && $value !== '')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
        @endforeach
        <label for="quality-period">Periodo</label>
        <select id="quality-period" name="periodo" onchange="this.form.submit()">
            @foreach ($periods as $item)
                <option value="{{ $item->id_periodo }}" @selected(($period?->id_periodo) === $item->id_periodo)>{{ $item->codigo }}</option>
            @endforeach
        </select>
    </form>
@else
    <span class="quality-period">Sin periodos registrados</span>
@endif
