@extends('modules.gestion-matriculas.layout')

@section('title', 'Bitácora de '.$estudiante->nombre)
@section('page-label', 'Bitácora')

@section('content')
    <x-page-header :title="($estudiante->nombre)">
        <x-slot:beforeTitle>
            <span class="quality-eyebrow">Bitácora de seguimiento</span>
        </x-slot:beforeTitle>
        <p>Código {{ $estudiante->codigo }}. {{ $resumen['entradas'] }} entrada(s) de seguimiento · {{ $resumen['pendientes'] }} revisión(es) pendiente(s).</p>
        <x-slot:actions>
            <a class="pm-button is-secondary" href="{{ route('gestion-matriculas.coordinacion.casos', ['buscar' => $estudiante->codigo, 'periodo' => 0]) }}">Volver a la lista</a>
        </x-slot:actions>
    </x-page-header>

    <section class="quality-panel" aria-labelledby="casos-titulo">
        <header class="quality-panel-heading"><div><h2 id="casos-titulo">Cursos en matrícula no regular</h2></div></header>
        @foreach ($casos as $caso)
            <div class="pm-course">
                <div>
                    <strong><a href="{{ route('gestion-matriculas.coordinacion.bitacora', [$estudiante->codigo, 'caso' => $caso->id_caso]) }}" @if ($caso->id_caso === $casoElegido->id_caso) aria-current="true" @endif>{{ $caso->curso }}</a></strong>
                    <small>{{ $caso->periodo }} · {{ $caso->veces }}.ª matrícula · {{ $caso->motivo }}</small>
                </div>
                <div>@include('modules.gestion-matriculas.partials.estado', ['valor' => $caso->estado])</div>
            </div>
        @endforeach
    </section>

    <div class="pm-grid pm-mt">
        <section class="quality-panel" aria-labelledby="historial-titulo">
            <header class="quality-panel-heading"><div><h2 id="historial-titulo">Historial</h2></div>
                <nav class="pm-tabs" aria-label="Filtrar por categoría">
                    <a href="{{ route('gestion-matriculas.coordinacion.bitacora', $estudiante->codigo) }}" @if (! $categoria) aria-current="page" @endif>Todas</a>
                    @foreach ($categorias as $c)<a href="{{ route('gestion-matriculas.coordinacion.bitacora', [$estudiante->codigo, 'categoria' => $c]) }}" @if ($categoria === $c) aria-current="page" @endif>{{ $c }}</a>@endforeach
                </nav>
            </header>
            <ul class="pm-timeline">
                @forelse ($entradas as $e)
                    <li>
                        <span class="pm-chip">{{ $e->categoria }}</span>
                        <div>
                            <strong>{{ $e->titulo }}</strong>
                            <small>{{ $e->curso }} · {{ \Illuminate\Support\Carbon::parse($e->creada_en)->timezone('America/Lima')->format('d/m/Y H:i') }} · {{ $e->automatica ? 'Sistema' : ($e->autor ?? 'Usuario') }}</small>
                            <p>{{ $e->observacion }}</p>
                            @if ($e->acuerdo)<p><strong>Acuerdo:</strong> {{ $e->acuerdo }}</p>@endif
                            @if ($e->fecha_seguimiento)<small>Próxima revisión: {{ \Illuminate\Support\Carbon::parse($e->fecha_seguimiento)->format('d/m/Y') }}</small>@endif
                        </div>
                        @unless ($e->automatica)
                            <form method="POST" action="{{ route('gestion-matriculas.coordinacion.bitacora.destroy', $e->id_entrada) }}" onsubmit="return confirm('¿Eliminar esta entrada?')">@csrf @method('DELETE')<button class="pm-button is-danger is-small" type="submit">Eliminar</button></form>
                        @endunless
                    </li>
                @empty
                    <li><span></span><div class="pm-muted">Todavía no hay entradas.</div></li>
                @endforelse
            </ul>
        </section>

        <section class="quality-panel" aria-labelledby="nueva-titulo">
            <header class="quality-panel-heading"><div><h2 id="nueva-titulo">Nueva entrada</h2><p>{{ $casoElegido->curso }}</p></div></header>
            <form class="pm-body pm-form" method="POST" action="{{ route('gestion-matriculas.coordinacion.bitacora.store', $estudiante->codigo) }}">@csrf
                <input type="hidden" name="id_caso" value="{{ $casoElegido->id_caso }}">
                <div class="pm-form-row">
                    <label class="pm-field"><span>Categoría</span><select name="categoria">@foreach ($categorias as $c)<option @selected(old('categoria') === $c)>{{ $c }}</option>@endforeach</select></label>
                    <label class="pm-field"><span>Motivo</span><select name="motivo">@foreach ($motivos as $m)<option @selected(old('motivo', $casoElegido->motivo) === $m)>{{ $m }}</option>@endforeach</select></label>
                </div>
                <label class="pm-field"><span>Título</span><input name="titulo" maxlength="90" value="{{ old('titulo') }}" required></label>
                <label class="pm-field"><span>Observación</span><textarea name="observacion" maxlength="1500" required>{{ old('observacion') }}</textarea></label>
                <label class="pm-field"><span>Acuerdo (opcional)</span><textarea name="acuerdo" maxlength="600">{{ old('acuerdo') }}</textarea></label>
                <div class="pm-form-row">
                    <label class="pm-field"><span>Próxima revisión</span><input type="date" name="fecha_seguimiento" min="{{ now()->toDateString() }}" value="{{ old('fecha_seguimiento') }}"></label>
                    <label class="pm-field"><span>Fuente</span><input name="fuente" maxlength="120" value="{{ old('fuente') }}"></label>
                </div>
                <button class="pm-button" type="submit">Añadir a la bitácora</button>
            </form>
        </section>
    </div>
@endsection
