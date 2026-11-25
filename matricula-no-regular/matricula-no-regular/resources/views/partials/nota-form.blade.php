@php $nota = $nota ?? null; @endphp
<form method="POST" action="{{ $action }}">
  @csrf
  @if($nota) @method('PUT') @endif
  <div class="field"><label for="curso">Curso *</label>
    <select id="curso" name="curso">
      <option value="">Selecciona un curso…</option>
      @foreach(collect($cursos)->groupBy('ciclo') as $ciclo => $list)
        <optgroup label="Ciclo {{ $ciclo }}">@foreach($list->unique('curso') as $c)<option @selected(old('curso', $nota?->curso) === $c['curso'])>{{ $c['curso'] }}</option>@endforeach</optgroup>
      @endforeach
    </select>@error('curso')<div class="err">{{ $message }}</div>@enderror</div>
  <div class="row">
    <div class="field"><label for="periodo">Periodo *</label><input type="text" id="periodo" name="periodo" value="{{ old('periodo', $nota?->periodo ?? $cfg['periodo']) }}" placeholder="2026-II">@error('periodo')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="nota">Nota final (0–20) *</label><input type="number" id="nota" name="nota" min="0" max="20" step="0.01" value="{{ old('nota', $nota?->nota) }}" placeholder="14.5">@error('nota')<div class="err">{{ $message }}</div>@enderror</div>
  </div>
  <div class="field"><label for="observacion">Observación</label><textarea id="observacion" name="observacion" style="min-height:64px" maxlength="255">{{ old('observacion', $nota?->observacion) }}</textarea>@error('observacion')<div class="err">{{ $message }}</div>@enderror</div>
  <button class="btn"><svg class="i sm"><use href="#i-check"/></svg>{{ $nota ? 'Guardar cambios' : 'Registrar nota' }}</button>
  @if($nota)<a class="btn ghost" href="{{ route('alumno.notas.index') }}">Cancelar</a>@endif
</form>
