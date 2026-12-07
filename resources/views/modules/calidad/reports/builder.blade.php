@extends('layouts.calidad')

@section('title', 'Constructor de informes · '.$framework_label)
@section('page-label', 'Constructor de informes')

@section('content')
    @php
        use App\Modules\Calidad\Support\Labels;
        use App\Modules\Calidad\Services\IndicatorReportService;

        $slug = Labels::marco($framework)['slug'];
        $value = static function (string $key, mixed $default = '') use ($fields): mixed {
            $input = old($key, $fields[$key] ?? $default);

            return is_scalar($input) ? $input : $default;
        };
        $selection = static fn (string $key, array $default): array => array_map('strval', array_filter((array) old($key, $errors->any() ? [] : $default), 'is_scalar'));
        $chosen = $selection('indicadores', $selectedIds);
        $chosenPeriods = $selection('periodos', $fields['periodos'] ?? array_filter([$period?->id_periodo]));
        $sections = $selection('secciones', $fields['secciones']);
        $allowReport = $availablePeriods->isNotEmpty() && ($catalog->isNotEmpty() || $requirements->isNotEmpty());
    @endphp
    <div class="quality-page quality-report">
        <x-page-header title="Constructor de informes" description="Selecciona los indicadores, revisa el contenido y descarga el informe institucional en PDF.">
            <x-slot:actions>
                <a class="institution-btn institution-btn--secondary" href="{{ route('calidad.indicators.framework', ['marco' => $slug, 'periodo' => $period?->id_periodo]) }}">Volver a indicadores</a>
            </x-slot:actions>
        </x-page-header>

        <nav class="quality-frame-tabs" aria-label="Marco del informe">
            @foreach (['UNT', 'ICACIT', 'SINEACE'] as $key)
                <a href="{{ route('calidad.indicators.reports.builder', ['marco' => Labels::marco($key)['slug'], 'periodo' => $period?->id_periodo]) }}"
                    @class(['is-current' => $framework === $key]) @if ($framework === $key) aria-current="page" @endif>
                    <strong>{{ Labels::marco($key)['label'] }}</strong>
                    <small>{{ $key === 'UNT' ? 'Indicadores institucionales' : 'Indicadores y requisitos de acreditación' }}</small>
                </a>
            @endforeach
        </nav>

        @if (($framework_info['complete'] ?? true) === false)
            <div class="q-hint" role="note">
                <x-calidad.icon name="warning" />
                <span><strong>Catálogo parcial.</strong> {{ $framework_info['edicion'] ?? '' }}. Los pendientes de validación pueden incluirse en el informe.</span>
            </div>
        @endif

        @if (! $allowReport)
            <section class="quality-panel quality-empty">
                <h2>{{ $availablePeriods->isEmpty() ? 'Sin periodos académicos' : 'Sin catálogo disponible' }}</h2>
                <p>{{ $availablePeriods->isEmpty() ? 'El constructor estará disponible cuando se registre un periodo académico.' : 'Este marco aún no tiene indicadores ni requisitos disponibles para el informe.' }}</p>
            </section>
        @else
            <form action="{{ route('calidad.indicators.reports.preview', ['marco' => $slug, 'periodo' => $period?->id_periodo]).'#vista-informe' }}" method="POST" class="quality-report-layout">
                @csrf
                <input type="hidden" name="marco" value="{{ $slug }}">

                <div class="quality-report-steps">
                    <section class="quality-panel quality-report-step" aria-labelledby="informe-alcance">
                        <header><h2 id="informe-alcance">1. Alcance</h2><p>{{ $school }} · {{ $framework_label }}</p></header>
                        <div class="quality-report-fields">
                            <fieldset class="quality-report-wide quality-report-mode">
                                <legend>Tipo de informe</legend>
                                <label class="quality-report-check"><input type="radio" name="modo" value="reciente" @checked($value('modo', 'reciente') !== 'comparar')><span>Un periodo con su historial</span></label>
                                @if ($availablePeriods->count() > 1)
                                    <label class="quality-report-check"><input type="radio" name="modo" value="comparar" @checked($value('modo') === 'comparar')><span>Comparar periodos elegidos</span></label>
                                @endif
                            </fieldset>
                            <div class="quality-report-wide quality-report-fields quality-report-recent">
                                <label>Periodo académico
                                    <select name="periodo">
                                        @foreach ($availablePeriods as $item)
                                            <option value="{{ $item->id_periodo }}" @selected((int) $value('periodo', $period?->id_periodo) === (int) $item->id_periodo)>{{ $item->codigo }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label>Periodos en la tendencia
                                    <select name="historial">
                                        @foreach (range(1, IndicatorReportService::MAX_HISTORY) as $count)
                                            <option value="{{ $count }}" @selected((int) $value('historial', 4) === $count)>{{ $count }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </div>
                            <fieldset class="quality-report-wide quality-report-compare">
                                <legend>Periodos a comparar</legend>
                                <p>Elige entre dos y seis. El más reciente será el periodo de corte.</p>
                                <div class="quality-report-options quality-report-periods">
                                    @foreach ($availablePeriods as $item)
                                        <label class="quality-report-check"><input type="checkbox" name="periodos[]" value="{{ $item->id_periodo }}" @checked(in_array((string) $item->id_periodo, $chosenPeriods, true))><span>{{ $item->codigo }}</span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <label class="quality-report-wide">Título personalizado <span class="quality-report-optional">(opcional)</span>
                                <input name="titulo" maxlength="160" value="{{ $value('titulo') }}" placeholder="Informe de indicadores · {{ $framework_label }}">
                            </label>
                        </div>
                    </section>

                    <section class="quality-panel quality-report-step" aria-labelledby="informe-indicadores" x-data>
                        <header class="quality-report-heading">
                            <div><h2 id="informe-indicadores">2. Indicadores</h2><p>{{ $catalog->count() }} disponibles en {{ $framework_label }}.</p></div>
                            @if ($catalog->isNotEmpty())
                                <div class="quality-report-tools" x-cloak>
                                    <button type="button" class="institution-btn institution-btn--secondary" @click="$refs.indicadores.querySelectorAll('input').forEach(input => input.checked = true)">Seleccionar todos</button>
                                    <button type="button" class="institution-btn institution-btn--secondary" @click="$refs.indicadores.querySelectorAll('input').forEach(input => input.checked = false)">Quitar todos</button>
                                </div>
                            @endif
                        </header>
                        @if ($catalog->isEmpty())
                            <p>El catálogo de indicadores está vacío. Puedes generar la sección de alineamiento con los requisitos disponibles.</p>
                        @else
                            <div class="quality-report-catalog" x-ref="indicadores">
                                @foreach ($catalog->groupBy(fn (array $item): string => match ($item['origin']) {
                                    'EXTRA' => 'Mediciones propuestas',
                                    'UNT' => $framework === 'UNT' ? ($item['process_name'] ?? 'Otros indicadores UNT') : 'Indicadores UNT de apoyo',
                                    default => 'Indicadores oficiales verificados',
                                }) as $group => $items)
                                    <fieldset>
                                        <legend>{{ $group }}</legend>
                                        @foreach ($items as $item)
                                            <label class="quality-report-check">
                                                <input type="checkbox" name="indicadores[]" value="{{ $item['id'] }}" @checked(in_array((string) $item['id'], $chosen, true))>
                                                <span><strong class="quality-code">{{ $item['code'] }}</strong> {{ $item['name'] }}</span>
                                            </label>
                                        @endforeach
                                    </fieldset>
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section class="quality-panel quality-report-step" aria-labelledby="informe-secciones">
                        <header><h2 id="informe-secciones">3. Secciones</h2><p>Elige qué apartados aparecerán en el PDF.</p></header>
                        <div class="quality-report-options">
                            @foreach ($sectionOptions as $key => $label)
                                <label class="quality-report-check"><input type="checkbox" name="secciones[]" value="{{ $key }}" @checked(in_array($key, $sections, true))><span>{{ $label }}</span></label>
                            @endforeach
                        </div>
                    </section>

                    <section class="quality-panel quality-report-step" aria-labelledby="informe-texto">
                        <header><h2 id="informe-texto">4. Redacción y firmas</h2><p>Los campos son opcionales y se incorporan al elegir su sección.</p></header>
                        <div class="quality-report-fields">
                            @foreach (['resumen_ejecutivo' => 'Resumen ejecutivo', 'analisis' => 'Análisis de resultados y causas', 'conclusiones' => 'Conclusiones', 'recomendaciones' => 'Recomendaciones'] as $key => $label)
                                <label class="quality-report-wide">{{ $label }}
                                    <textarea name="{{ $key }}" rows="3" maxlength="6000">{{ $value($key) }}</textarea>
                                </label>
                            @endforeach
                            @foreach (['elaborado_por' => 'Elaborado por', 'cargo_elabora' => 'Cargo de quien elabora', 'aprobado_por' => 'Aprobado por', 'cargo_aprueba' => 'Cargo de quien aprueba'] as $key => $label)
                                <label>{{ $label }}<input name="{{ $key }}" maxlength="120" value="{{ $value($key) }}"></label>
                            @endforeach
                        </div>
                    </section>
                </div>

                <aside class="quality-panel quality-report-step quality-report-aside" aria-labelledby="informe-vista">
                    <header><h2 id="informe-vista">Vista previa</h2><p>{{ $framework_label }} · Corte {{ $period?->codigo }}</p></header>
                    <dl class="quality-report-stats">
                        <div><dt>Indicadores incluidos</dt><dd>{{ $summary['total'] }}</dd></div>
                        <div><dt>Con resultado</dt><dd>{{ $summary['measured'] }}</dd></div>
                        <div><dt>Con algún resultado validado</dt><dd>{{ $summary['validated'] }}</dd></div>
                        <div><dt>Sin resultado</dt><dd>{{ $summary['without_data'] }}</dd></div>
                        <div><dt>Secciones incluidas</dt><dd>{{ count($fields['secciones']) }}</dd></div>
                    </dl>
                    <p>Actualiza la vista previa para revisar los cambios del formulario.</p>
                    <button class="institution-btn institution-btn--secondary" type="submit">Actualizar vista previa</button>
                    <button class="institution-btn institution-btn--primary" type="submit" formaction="{{ route('calidad.indicators.reports.pdf', ['marco' => $slug, 'periodo' => $period?->id_periodo]) }}">Descargar PDF</button>
                </aside>
            </form>

            <section class="quality-panel quality-report-step quality-report-preview" id="vista-informe" aria-labelledby="informe-contenido">
                <header><h2 id="informe-contenido">Contenido del informe</h2><p>{{ $periods->pluck('codigo')->implode(' · ') }}</p></header>
                <details @if (request()->isMethod('post')) open @endif>
                    <summary>Revisar secciones para el PDF</summary>
                    <div class="quality-report-paper">
                        @include('modules.calidad.reports.content', ['sections' => $fields['secciones']])
                    </div>
                </details>
            </section>
        @endif
    </div>
@endsection
