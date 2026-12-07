@extends('modules.tesis-proyecto-tesis.layout')

@section('contenido')
    <x-page-header title="Rúbrica de verificación">
        <x-slot:beforeTitle>
            <p class="tz-crumb"><a href="{{ route('tesis-proyecto-tesis.director.panel') }}">Panel general</a> › Rúbrica</p>
        </x-slot:beforeTitle>
        <p>Versión vigente <strong>{{ $vigente->version }}</strong>
            · publicada el {{ $vigente->publicada_en?->format('d/m/Y H:i') ?? '—' }}
            por {{ $publicadaPor ?? '—' }}.
            La usan el asesor y el jurado en las verificaciones nuevas.</p>
        <x-slot:actions>
            @if ($borrador)
                <a class="tz-btn tz-btn-primary" href="{{ route('tesis-proyecto-tesis.director.rubrica.borrador') }}">Continuar borrador (versión {{ $borrador->version }})</a>
            @else
                <form method="POST" action="{{ route('tesis-proyecto-tesis.director.rubrica.borrador.crear') }}" x-data="{ enviando: false }" @submit="setTimeout(() => enviando = true)">
                    @csrf
                    <button class="tz-btn tz-btn-primary" type="submit" :disabled="enviando">Crear borrador</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($borrador)
        <div class="tz-alert is-info">Tienes un borrador de la <strong>versión {{ $borrador->version }}</strong> en edición, creado el {{ $borrador->creada_en?->format('d/m/Y H:i') }}. Nadie más lo ve ni lo usa hasta que lo publiques.</div>
    @else
        <p class="tz-muted tz-small">«Crear borrador» copia la versión vigente para que agregues, edites, reordenes o quites criterios. La vigente no cambia hasta que publiques.</p>
    @endif

    <div class="tz-grid">
        <article class="tz-card tz-stat"><strong>{{ $conteo['total'] }}</strong><span class="tz-muted">Criterios de la versión {{ $vigente->version }}</span></article>
        <article class="tz-card tz-stat"><strong>{{ $conteo['Proyecto'] }}</strong><span class="tz-muted">Aplican a Proyecto (9.º ciclo)</span></article>
        <article class="tz-card tz-stat"><strong>{{ $conteo['Tesis'] }}</strong><span class="tz-muted">Aplican a Tesis (10.º ciclo)</span></article>
    </div>

    @if ($vigente->nota_publicacion)
        <section class="tz-panel tz-panel-body"><strong>Cambios de esta versión:</strong> {{ $vigente->nota_publicacion }}</section>
    @endif

    @include('modules.tesis-proyecto-tesis.partials.rubrica-version', ['criterios' => $criterios])

    <section class="tz-panel" id="versiones">
        <div class="tz-panel-head"><h2>Historial de versiones</h2><span class="tz-muted tz-small">Cada revisión registrada queda ligada a la versión con la que se hizo.</span></div>
        <div class="tz-table-wrap"><table class="tz-table">
            <thead><tr><th scope="col">Versión</th><th scope="col">Estado</th><th scope="col">Publicada</th><th scope="col">Publicada por</th><th scope="col" class="tz-num">Proyecto</th><th scope="col" class="tz-num">Tesis</th><th scope="col" class="tz-num">Revisiones</th><th scope="col"><span class="sr-only">Acción</span></th></tr></thead>
            <tbody>
                @foreach ($versiones as $v)
                    <tr>
                        <td><strong>Versión {{ $v->version }}</strong></td>
                        <td><span class="tz-status is-{{ $v->estado === 'Vigente' ? 'success' : 'neutral' }}">{{ $v->estado === 'Vigente' ? 'Vigente' : 'Historial' }}</span></td>
                        <td>{{ $v->publicada_en?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>{{ $v->publicada_por_nombre }}</td>
                        <td class="tz-num">{{ $v->conteo['Proyecto'] }}</td>
                        <td class="tz-num">{{ $v->conteo['Tesis'] }}</td>
                        <td class="tz-num">{{ $v->revisiones }}</td>
                        <td><a href="{{ route('tesis-proyecto-tesis.director.rubrica.version', $v) }}">Ver<span class="sr-only"> versión {{ $v->version }}</span></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <x-list-pagination :page="$versiones" label="Versiones de la rúbrica" anchor="versiones" />
    </section>
@endsection
