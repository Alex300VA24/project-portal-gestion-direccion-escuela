{{--
    Formulario de un criterio del borrador (agregar o editar). Requiere: $accionUrl, $sufijo (único en la página),
    $secciones, $aplica; opcional $c (criterio que se edita). Si la validación falla, se reabre con lo escrito.
--}}
@php
    $tzEditado = old('criterio_editado');
    $tzEsEste = $c ? $tzEditado === $c->uuid : (old('descripcion') !== null && $tzEditado === null);
    $tzValor = fn (string $campo, $porDefecto) => $tzEsEste ? old($campo, $porDefecto) : $porDefecto;
@endphp
<form method="POST" action="{{ $accionUrl }}" class="tz-panel-body" x-data="{ enviando: false }" @submit="setTimeout(() => enviando = true)">
    @csrf
    @if ($c)<input type="hidden" name="criterio_editado" value="{{ $c->uuid }}">@endif
    <div class="tz-fields">
        <div class="tz-field">
            <label for="seccion-{{ $sufijo }}">Sección *</label>
            <input id="seccion-{{ $sufijo }}" name="seccion" class="tz-input" list="secciones-rubrica" maxlength="80" required
                   value="{{ $tzValor('seccion', $c?->seccion ?? '') }}" @if ($tzEsEste && $errors->has('seccion')) aria-invalid="true" @endif>
            <span class="tz-hint">Elige una existente o escribe una nueva.</span>
            @if ($tzEsEste) @error('seccion') <span class="tz-error">{{ $message }}</span> @enderror @endif
        </div>
        <div class="tz-field">
            <label for="aplica-{{ $sufijo }}">Aplica a *</label>
            <select id="aplica-{{ $sufijo }}" name="aplica_a" class="tz-select" required>
                @foreach ($aplica as $opcion)
                    <option value="{{ $opcion }}" @selected($tzValor('aplica_a', $c?->aplica_a ?? 'Ambas') === $opcion)>{{ $opcion === 'Ambas' ? 'Proyecto y Tesis' : 'Solo '.$opcion }}</option>
                @endforeach
            </select>
            @if ($tzEsEste) @error('aplica_a') <span class="tz-error">{{ $message }}</span> @enderror @endif
        </div>
        <div class="tz-field is-wide">
            <label for="descripcion-{{ $sufijo }}">Descripción *</label>
            <textarea id="descripcion-{{ $sufijo }}" name="descripcion" class="tz-textarea" style="min-height: 72px" minlength="10" maxlength="1000" required
                      @if ($tzEsEste && $errors->has('descripcion')) aria-invalid="true" @endif>{{ $tzValor('descripcion', $c?->descripcion ?? '') }}</textarea>
            @if ($tzEsEste) @error('descripcion') <span class="tz-error">{{ $message }}</span> @enderror @endif
        </div>
        <label class="tz-check is-wide" style="grid-column: 1 / -1">
            <input type="checkbox" name="permite_no_aplica" value="1" @checked((bool) $tzValor('permite_no_aplica', $c?->permite_no_aplica ?? false))>
            <span>Permite marcar «no aplica» (por ejemplo, la hipótesis en investigaciones no cuantitativas)</span>
        </label>
    </div>
    <div class="tz-actions" style="margin-top: 12px">
        <button class="tz-btn tz-btn-navy" type="submit" :disabled="enviando">{{ $c ? 'Guardar cambios' : 'Agregar criterio' }}</button>
        @if ($c)<button class="tz-btn tz-btn-secondary" type="button" @click="editar = false">Cancelar</button>@endif
    </div>
</form>
