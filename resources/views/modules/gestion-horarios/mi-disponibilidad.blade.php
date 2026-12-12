<div class="quality-page gh-ui gh-docente" style="padding:1.5rem 1rem;margin:0 auto;max-width:1180px">
    @include('modules.gestion-horarios.ui-estilos')
    <style>
        .gh-docente__cabecera{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:1rem}
        .gh-docente__periodo{display:flex;align-items:center;gap:.6rem;flex-wrap:wrap}
        .gh-docente__periodo select{min-width:125px}
        .gh-docente__panel{padding:1rem 1.2rem;margin-bottom:1rem}
        .gh-docente__panel h2{margin:0 0 .75rem}
        .gh-docente__vacio{text-align:center;padding:2.5rem 1rem}
        .gh-docente__vacio svg{width:36px;height:36px;color:var(--gh-ui-muted);margin:0 auto .7rem;display:block}
        .gh-docente__vacio p{color:var(--gh-ui-muted)}
        .gh-docente__tabla{width:100%;min-width:480px}
        .gh-docente__tabla-scroll{overflow-x:auto}
        .gh-docente__tabla td:last-child,.gh-docente__tabla th:last-child{text-align:center}
        .gh-docente__cursos-titulo{display:flex;justify-content:space-between;align-items:baseline;gap:.5rem;flex-wrap:wrap}
        .gh-docente__cursos-titulo small{color:var(--gh-ui-muted)}
        .gh-docente__cursos-titulo h2{margin-bottom:.5rem}
        @@media(max-width:640px){.gh-docente__cabecera{align-items:flex-start}.gh-docente__periodo{width:100%}.gh-docente__panel{padding:.8rem}}
    </style>
    <div class="gh-docente__cabecera">
        @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Mi disponibilidad', 'icono' => 'availability'])
        @if (! $error_consulta && $acceso && $periodos->isNotEmpty())
            <div class="gh-docente__periodo">
                <label for="periodo-propio">Periodo académico</label>
                <select id="periodo-propio" class="quality-select" wire:model.live="periodo" wire:loading.attr="disabled" wire:target="periodo">
                    <option value="">Seleccione un periodo</option>
                    @foreach ($periodos as $p)
                        <option value="{{ $p->id_periodo }}">{{ $p->codigo }}</option>
                    @endforeach
                </select>
                <span wire:loading wire:target="periodo" role="status">Actualizando…</span>
            </div>
        @endif
    </div>
    @if ($error_consulta)
        <div class="quality-alert" role="alert">No se pudo consultar la información. Intente nuevamente.</div>
    @elseif (! $acceso)
        <div class="quality-alert" role="status">No se pudo verificar la vinculación docente. Comuníquese con la administración.</div>
    @elseif ($periodos->isEmpty() || ($periodo_valido && $asignaciones->isEmpty()))
        <section class="quality-panel gh-docente__vacio" aria-labelledby="sin-cursos-titulo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/><circle cx="14" cy="15" r="3"/><path d="M14 13v2l1 1"/></svg>
            <h2 id="sin-cursos-titulo">Sin cursos asignados</h2>
            <p>Podrá registrar su disponibilidad cuando se le asignen cursos.</p>
        </section>
    @elseif (! $periodo_valido)
        <div class="quality-empty" role="status">Seleccione un periodo con asignaciones.</div>
    @else
        @php
            $horasConocidas = $asignaciones->every(fn($a) => isset($a->horas));
            $carga = $horasConocidas ? $asignaciones->unique(fn($a) => $a->compartida ?? $a->id_asignacion)->sum('horas') : null;
        @endphp
        <section class="quality-panel gh-docente__panel" aria-labelledby="mis-cursos-titulo">
            <div class="gh-docente__cursos-titulo">
                <h2 id="mis-cursos-titulo">Cursos asignados</h2>
                @if ($carga !== null)
                    <small>{{ $carga }} horas semanales</small>
                @endif
            </div>
            <div class="gh-docente__tabla-scroll" tabindex="0" role="region" aria-label="Cursos asignados">
                <table class="gh-docente__tabla">
                    <thead><tr><th scope="col">Curso</th><th scope="col">Ciclo</th><th scope="col">Sección</th><th scope="col">Actividad</th><th scope="col">Horas</th></tr></thead>
                    <tbody>
                        @foreach ($asignaciones as $a)
                            <tr>
                                <td>{{ $a->nombre }} <small>({{ $a->curso }})</small>
                                    @if (isset($a->sede) && $a->sede === 'VALLE_JEQUETEPEQUE')
                                        <br><small>Valle Jequetepeque</small>
                                    @endif</td>
                                <td>{{ $a->ciclo }}</td>
                                <td>{{ $a->seccion }}</td>
                                <td>{{ ['T'=>'Teoría','P'=>'Práctica','LAB'=>'Laboratorio','TEORIA'=>'Teoría','PRACTICA'=>'Práctica','LABORATORIO'=>'Laboratorio','TALLER'=>'Taller'][$a->tipo_actividad] ?? $a->tipo_actividad }}{{ isset($a->grupo) ? ' · '.$a->grupo : '' }}</td>
                                <td>{{ $a->horas ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @if ($estado === 'REQUIERE_REVISION')
            <p class="quality-alert" role="alert">Secretaría debe revisar su disponibilidad.</p>
        @endif
        @livewire(\App\Modules\GestionHorarios\Livewire\DisponibilidadSemanal::class, ['periodo' => (int) $periodo], key('mi-disponibilidad-'.$periodo))
    @endif
</div>
