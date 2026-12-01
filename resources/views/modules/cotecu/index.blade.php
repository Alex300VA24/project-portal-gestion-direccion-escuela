@extends('layouts.cotecu')

@section('title', 'Inicio')

@section('content')
    <div class="quality-page">
        <x-page-header title="COTECU">
            <p>Coordinación técnica curricular. Desde aquí se administrarán las listas de cotejo, los planes curriculares y los sílabos.</p>
        </x-page-header>

        @if ($indicador)
            <div class="quality-panel-heading">
                <h2>Indicadores del semestre académico {{ $indicador['periodo']->codigo }}</h2>
            </div>

            <section class="quality-summary" aria-label="Sílabos aprobados antes del inicio del semestre">
                <div class="quality-score" style="--score: {{ $indicador['porcentaje'] }}">
                    <div>
                        <strong>{{ number_format($indicador['porcentaje'], 1) }}%</strong>
                        <span>aprobados antes del inicio</span>
                    </div>
                </div>
                <div>
                    <p><strong>{{ $indicador['aTiempo'] }} de {{ $indicador['aprobados'] }} sílabos aprobados antes del inicio del semestre {{ $indicador['periodo']->codigo }}</strong></p>
                    <p>Se compara la fecha de aprobación de cada sílabo validado con el inicio del semestre.</p>
                </div>
                <dl class="quality-summary-facts">
                    <div><dt>Inicio</dt><dd>{{ $indicador['periodo']->fecha_inicio->format('d/m/Y') }}</dd></div>
                </dl>
            </section>

            <p class="quality-list-empty">Estos indicadores estarán presentes mientras dure el semestre actual. Luego de esa fecha, todos marcarán un valor por defecto.</p>
        @elseif ($cursosProfesor === null)
            <section class="quality-empty">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3h6v3H9z"/><path d="M15 4.5h2.5A1.5 1.5 0 0 1 19 6v13.5A1.5 1.5 0 0 1 17.5 21h-11A1.5 1.5 0 0 1 5 19.5V6a1.5 1.5 0 0 1 1.5-1.5H9"/><path d="M9 12l2 2 4-4"/></svg>
                <h2>Aún no hay secciones disponibles</h2>
                <p>Las listas de cotejo, los planes curriculares y los sílabos se irán incorporando de a poco. El contenido aparecerá aquí cuando cada sección esté habilitada.</p>
            </section>
        @elseif ($cursosProfesor['cursos']->isEmpty())
            <section class="quality-empty">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3h6v3H9z"/><path d="M15 4.5h2.5A1.5 1.5 0 0 1 19 6v13.5A1.5 1.5 0 0 1 17.5 21h-11A1.5 1.5 0 0 1 5 19.5V6a1.5 1.5 0 0 1 1.5-1.5H9"/><path d="M9 12l2 2 4-4"/></svg>
                <h2>No tienes cursos asignados en {{ $cursosProfesor['periodo']->codigo }}</h2>
                <p>Tus cursos del semestre activo aparecerán acá con el estado de su sílabo.</p>
            </section>
        @else
            <div class="quality-panel-heading">
                <h2>Tus cursos del semestre académico {{ $cursosProfesor['periodo']->codigo }}</h2>
            </div>

            <section class="quality-summary" aria-label="Sílabos subidos de tus cursos">
                <div class="quality-score" style="--score: {{ $cursosProfesor['porcentaje'] }}">
                    <div>
                        <strong>{{ number_format($cursosProfesor['porcentaje'], 1) }}%</strong>
                        <span>sílabos subidos</span>
                    </div>
                </div>
                <div>
                    <p><strong>{{ $cursosProfesor['subidos'] }} de {{ $cursosProfesor['total'] }} sílabos subidos de tus cursos designados</strong></p>
                    <p>Cada curso de tu carga del semestre activo, con el estado de su sílabo.</p>
                </div>
                <dl class="quality-summary-facts">
                    <div><dt>Inicio</dt><dd>{{ $cursosProfesor['periodo']->fecha_inicio->format('d/m/Y') }}</dd></div>
                </dl>
            </section>

            <p class="quality-list-empty">«Subido» indica que ya registraste el sílabo del curso en este semestre.</p>

            {{-- quality-plan-list (space-between) mantiene todos los
                 títulos alineados a la izquierda y el badge del estado
                 pegado al borde derecho, sin importar cuán ancho sea. --}}
            <section class="quality-panel" aria-label="Cursos del semestre">
                <div class="quality-plan-list">
                    @foreach ($cursosProfesor['cursos'] as $curso)
                        <article>
                            <div>
                                <strong>{{ $curso->curso_nombre }}</strong>
                                <small>Sección {{ $curso->seccion_codigo }} · Ciclo {{ $curso->ciclo }}</small>
                            </div>
                            @if ($curso->subido)
                                <span class="quality-status is-success">Subido</span>
                            @else
                                <span class="quality-status is-danger">No Subido</span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
