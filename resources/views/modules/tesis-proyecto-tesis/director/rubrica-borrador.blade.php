@extends('modules.tesis-proyecto-tesis.layout')

@section('contenido')
    @include('modules.tesis-proyecto-tesis.partials.volver', ['url' => route('tesis-proyecto-tesis.director.rubrica'), 'a' => 'Rúbrica'])
    <x-page-header :title="'Borrador · versión '.$borrador->version">
        <x-slot:beforeTitle>
            <p class="tz-crumb"><a href="{{ route('tesis-proyecto-tesis.director.rubrica') }}">Rúbrica</a> › Borrador</p>
        </x-slot:beforeTitle>
        <p>Copia de la versión vigente {{ $vigente->version }}. Solo tú lo ves: asesores y jurados siguen usando la versión {{ $vigente->version }} hasta que publiques.</p>
    </x-page-header>

    <datalist id="secciones-rubrica">
        @foreach ($secciones as $s)<option value="{{ $s }}"></option>@endforeach
    </datalist>

    <div class="tz-grid">
        <article class="tz-card tz-stat"><strong>{{ $conteo['total'] }}</strong><span class="tz-muted">Criterios activos</span></article>
        <article class="tz-card tz-stat"><strong style="color: {{ $conteo['Proyecto'] ? 'var(--tz-navy)' : 'var(--tz-danger)' }}">{{ $conteo['Proyecto'] }}</strong><span class="tz-muted">Aplican a Proyecto</span></article>
        <article class="tz-card tz-stat"><strong style="color: {{ $conteo['Tesis'] ? 'var(--tz-navy)' : 'var(--tz-danger)' }}">{{ $conteo['Tesis'] }}</strong><span class="tz-muted">Aplican a Tesis</span></article>
        <article class="tz-card tz-stat"><strong>{{ $quitados->total() }}</strong><span class="tz-muted">Quitados</span></article>
    </div>

    @if ($errores !== [])
        <div class="tz-alert is-warning" role="status">
            <div><strong>Antes de publicar, corrige:</strong>
                <ul>@foreach ($errores as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <section class="tz-panel">
        <div class="tz-panel-head"><h2>Criterios de la versión {{ $borrador->version }}</h2><span class="tz-muted tz-small">Usa las flechas para cambiar el orden. «Quitar» no borra: lo excluye de esta versión.</span></div>
        @php($tzSeccionAnterior = null)
        @forelse ($criterios as $c)
            @if ($c->seccion !== $tzSeccionAnterior)
                <div class="tz-rubric-sec">{{ $c->seccion }}</div>
                @php($tzSeccionAnterior = $c->seccion)
            @endif
            <div class="tz-rubric-row" id="criterio-{{ $c->uuid }}" x-data="{ editar: @js(old('criterio_editado') === $c->uuid) }">
                <div class="tz-rubric-line">
                    <b>{{ $c->orden }}</b>
                    <div style="display: grid; gap: 6px">
                        <span id="desc-{{ $c->uuid }}">{{ $c->descripcion }}</span>
                        <div class="tz-tags">
                            <span class="tz-status is-{{ $c->aplica_a === 'Ambas' ? 'neutral' : 'info' }}">{{ $c->aplica_a === 'Ambas' ? 'Proyecto y Tesis' : 'Solo '.$c->aplica_a }}</span>
                            @if ($c->permite_no_aplica)<span class="tz-status is-neutral">Admite «no aplica»</span>@endif
                        </div>
                    </div>
                    <div class="tz-actions">
                        <form method="POST" action="{{ route('tesis-proyecto-tesis.director.rubrica.criterios.mover', $c) }}">
                            @csrf<input type="hidden" name="direccion" value="subir">
                            <button class="tz-btn tz-btn-secondary tz-btn-sm" type="submit" @disabled($loop->first) aria-label="Subir el criterio {{ $c->orden }}" title="Subir">↑</button>
                        </form>
                        <form method="POST" action="{{ route('tesis-proyecto-tesis.director.rubrica.criterios.mover', $c) }}">
                            @csrf<input type="hidden" name="direccion" value="bajar">
                            <button class="tz-btn tz-btn-secondary tz-btn-sm" type="submit" @disabled($loop->last) aria-label="Bajar el criterio {{ $c->orden }}" title="Bajar">↓</button>
                        </form>
                        <button class="tz-btn tz-btn-secondary tz-btn-sm" type="button" @click="editar = !editar" :aria-expanded="editar" aria-controls="editar-{{ $c->uuid }}">Editar<span class="sr-only"> el criterio {{ $c->orden }}</span></button>
                        <form method="POST" action="{{ route('tesis-proyecto-tesis.director.rubrica.criterios.quitar', $c) }}">
                            @csrf<button class="tz-btn tz-btn-danger tz-btn-sm" type="submit">Quitar<span class="sr-only"> el criterio {{ $c->orden }}</span></button>
                        </form>
                    </div>
                </div>
                <div id="editar-{{ $c->uuid }}" x-show="editar" x-cloak>
                    @include('modules.tesis-proyecto-tesis.partials.criterio-form', ['accionUrl' => route('tesis-proyecto-tesis.director.rubrica.criterios.actualizar', $c), 'sufijo' => $c->uuid, 'c' => $c])
                </div>
            </div>
        @empty
            @include('modules.tesis-proyecto-tesis.partials.vacio', ['titulo' => 'El borrador no tiene criterios activos', 'texto' => 'Agrega al menos uno para Proyecto y uno para Tesis.'])
        @endforelse
    </section>

    <section class="tz-panel" id="agregar">
        <div class="tz-panel-head"><h2>Agregar criterio</h2><span class="tz-muted tz-small">Se agrega al final; luego puedes moverlo.</span></div>
        @include('modules.tesis-proyecto-tesis.partials.criterio-form', ['accionUrl' => route('tesis-proyecto-tesis.director.rubrica.criterios.agregar'), 'sufijo' => 'nuevo', 'c' => null])
    </section>

    @if ($quitados->isNotEmpty())
        <section class="tz-panel" id="quitados">
            <div class="tz-panel-head"><h2>Criterios quitados</h2><span class="tz-muted tz-small">No formarán parte de la versión {{ $borrador->version }}. Las revisiones antiguas conservan los suyos.</span></div>
            <ul class="tz-list">
                @foreach ($quitados as $q)
                    <li id="criterio-{{ $q->uuid }}">
                        <div class="tz-tags"><span class="tz-status is-neutral">{{ $q->seccion }}</span></div>
                        <span>{{ $q->descripcion }}</span>
                        <form method="POST" action="{{ route('tesis-proyecto-tesis.director.rubrica.criterios.restaurar', $q) }}">
                            @csrf<button class="tz-btn tz-btn-secondary tz-btn-sm" type="submit">Restaurar</button>
                        </form>
                    </li>
                @endforeach
            </ul>
            <x-list-pagination :page="$quitados" label="Criterios quitados" anchor="quitados" />
        </section>
    @endif

    <section class="tz-panel" id="publicar" x-data="{ abierto: @js($errors->has('confirmar') || $errors->has('publicar')), confirmado: false, enviando: false }">
        <div class="tz-panel-head"><h2>Publicar o descartar</h2></div>
        <div class="tz-panel-body" style="display: grid; gap: 14px">
            <p class="tz-prose">Al publicar, la versión {{ $borrador->version }} pasa a ser la vigente y la versión {{ $vigente->version }} queda en el historial.
                Las revisiones ya registradas conservan su versión.</p>
            <div class="tz-actions" x-show="!abierto">
                <button class="tz-btn tz-btn-primary" type="button" @click="abierto = true" @disabled($errores !== [])>Publicar versión {{ $borrador->version }}…</button>
                <div x-data="{ descartar: false }" class="tz-actions">
                    <button class="tz-btn tz-btn-secondary" type="button" x-show="!descartar" @click="descartar = true">Descartar borrador…</button>
                    <form method="POST" action="{{ route('tesis-proyecto-tesis.director.rubrica.borrador.descartar') }}" class="tz-actions" x-show="descartar" x-cloak>
                        @csrf
                        <span>¿Descartar el borrador? Se pierden los cambios; la vigente no cambia.</span>
                        <button class="tz-btn tz-btn-danger" type="submit">Sí, descartar</button>
                        <button class="tz-btn tz-btn-secondary" type="button" @click="descartar = false">No</button>
                    </form>
                </div>
            </div>

            <form method="POST" action="{{ route('tesis-proyecto-tesis.director.rubrica.borrador.publicar') }}" x-show="abierto" x-cloak @submit="setTimeout(() => enviando = true)">
                @csrf
                <fieldset class="tz-fieldset">
                <legend>Confirmar publicación de la versión {{ $borrador->version }}</legend>
                <ul class="tz-ayuda-lista">
                    <li>{{ $conteo['Proyecto'] }} criterios para Proyecto y {{ $conteo['Tesis'] }} para Tesis ({{ $conteo['total'] }} en total).</li>
                    @if ($enCurso->isEmpty())
                        <li>No hay verificaciones en curso: todas las verificaciones nuevas usarán la versión {{ $borrador->version }}.</li>
                    @else
                        <li><strong>Hay {{ $enCurso->count() }} {{ $enCurso->count() === 1 ? 'verificación en curso' : 'verificaciones en curso' }}</strong>
                            ({{ $enCurso->map(fn ($e) => $e->codigo.' · '.$e->etapa.' · v'.$e->version)->implode(', ') }}).
                            Se completarán con la versión con la que empezaron.</li>
                    @endif
                    <li>Se avisará a los asesores y jurados activos.</li>
                </ul>
                <div class="tz-field">
                    <label for="nota">Resumen de cambios (opcional, se incluye en el aviso)</label>
                    <textarea id="nota" name="nota" class="tz-textarea" maxlength="1000" placeholder="Por ejemplo: se agregó un criterio de ética y se precisó el de antecedentes.">{{ old('nota') }}</textarea>
                </div>
                <label class="tz-check"><input type="checkbox" name="confirmar" value="1" x-model="confirmado"> <span>Confirmo que quiero publicar la versión {{ $borrador->version }} como rúbrica vigente.</span></label>
                @error('confirmar') <span class="tz-error">{{ $message }}</span> @enderror
                <div class="tz-actions">
                    <button class="tz-btn tz-btn-primary" type="submit" :disabled="!confirmado || enviando">Sí, publicar versión {{ $borrador->version }}</button>
                    <button class="tz-btn tz-btn-secondary" type="button" @click="abierto = false; confirmado = false">Cancelar</button>
                </div>
                </fieldset>
            </form>
        </div>
    </section>
@endsection
