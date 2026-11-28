@extends('modules.tesis-proyecto-tesis.layout')

@section('contenido')
    @include('modules.tesis-proyecto-tesis.partials.volver', ['url' => route('tesis-proyecto-tesis.director.rubrica'), 'a' => 'Rúbrica'])
    <div class="tz-head">
        <div>
            <p class="tz-crumb"><a href="{{ route('tesis-proyecto-tesis.director.rubrica') }}">Rúbrica</a> › Versión {{ $version->version }}</p>
            <h1>Rúbrica · versión {{ $version->version }}</h1>
            <p>
                <span class="tz-status is-{{ $version->estado === 'Vigente' ? 'success' : 'neutral' }}">{{ $version->estado === 'Vigente' ? 'Vigente' : 'Historial' }}</span>
                Publicada el {{ $version->publicada_en?->format('d/m/Y H:i') ?? '—' }} por {{ $version->publicada_por_nombre }}
                · {{ $version->revisiones }} {{ $version->revisiones === 1 ? 'revisión registrada' : 'revisiones registradas' }} con esta versión.
            </p>
        </div>
    </div>

    <div class="tz-grid">
        <article class="tz-card tz-stat"><strong>{{ $conteo['total'] }}</strong><span class="tz-muted">Criterios</span></article>
        <article class="tz-card tz-stat"><strong>{{ $conteo['Proyecto'] }}</strong><span class="tz-muted">Aplican a Proyecto</span></article>
        <article class="tz-card tz-stat"><strong>{{ $conteo['Tesis'] }}</strong><span class="tz-muted">Aplican a Tesis</span></article>
    </div>

    @if ($version->nota_publicacion)
        <section class="tz-panel tz-panel-body"><strong>Cambios de esta versión:</strong> {{ $version->nota_publicacion }}</section>
    @endif

    @include('modules.tesis-proyecto-tesis.partials.rubrica-version', ['criterios' => $criterios])
@endsection
