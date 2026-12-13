<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Gestión de Ingreso y Nivelación F1–F3" />
    <section class="mx-auto max-w-6xl space-y-6 px-4 py-8">
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.index') }}">Volver a expedientes</a>
        <x-input-error :messages="$errors->all()" />
        @if (session('status'))<p role="status" class="rounded bg-green-50 p-3 text-green-900">{{ session('status') }}</p>@endif

        <div class="flex flex-wrap gap-2">
            @foreach ($ambitos as $a)
                <a class="rounded border px-3 py-1 text-sm {{ $escuela === (int) $a->id_escuela && $periodo === (int) $a->id_periodo ? 'bg-indigo-600 text-white' : 'bg-white' }}"
                    href="{{ route('seguimiento-estudiante.nivelacion.gestion.mostrar', [$a->id_escuela, $a->id_periodo]) }}">
                    {{ $a->escuela }} · {{ $a->periodo }}
                </a>
            @endforeach
        </div>

        @if ($escuela && $periodo && $config)
            @can('seguimiento-estudiante.nivelacion.criterios')
                <div class="rounded-lg bg-white p-5 space-y-4">
                    <h2 class="font-semibold">Cohorte F1 y Meta de Eficacia</h2>
                    <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.configuracion', [$escuela, $periodo]) }}" class="grid gap-3 sm:grid-cols-3">
                        @csrf
                        <input type="hidden" name="revision" value="{{ $config->revision }}">
                        <label class="text-sm">Año inicio F1 <input type="number" name="anio_inicio" value="{{ $config->anio_inicio }}" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Meta eficacia (%) <input type="number" step="0.01" name="meta_eficacia_defecto" value="{{ $config->meta_eficacia_defecto }}" class="mt-1 block w-full rounded border-gray-300"></label>
                        <div class="flex items-end"><x-primary-button>Guardar configuración</x-primary-button></div>
                    </form>

                    <h3 class="font-semibold pt-3 border-t">Criterios de diagnóstico F1</h3>
                    <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.criterios.guardar', [$escuela, $periodo]) }}" class="grid gap-3 sm:grid-cols-4">
                        @csrf
                        <label class="text-sm">Dimensión
                            <select name="id_dimension" class="mt-1 block w-full rounded border-gray-300">
                                @foreach ($dimensiones as $d)<option value="{{ $d->id_dimension }}">{{ $d->nombre }}</option>@endforeach
                            </select>
                        </label>
                        <label class="text-sm">Escala mín <input type="number" step="0.01" name="escala_min" value="0" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Escala máx <input type="number" step="0.01" name="escala_max" value="20" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Umbral BAJO (&lt;) <input type="number" step="0.01" name="umbral_bajo" value="11" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Umbral INTERMEDIO (&lt;) <input type="number" step="0.01" name="umbral_intermedio" value="14" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Fuente escala <input name="fuente_escala" value="Oficina de Admisión" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Referencia aprobación <input name="referencia_aprobacion" required class="mt-1 block w-full rounded border-gray-300"></label>
                        <div class="flex items-end"><x-primary-button>Aprobar criterio</x-primary-button></div>
                    </form>
                    <ul class="text-sm space-y-1">
                        @foreach ($criteriosVigentes as $c)
                            <li>{{ $c->dimension_nombre }} (v{{ $c->version }}): [{{ $c->escala_min }}–{{ $c->escala_max }}], BAJO &lt; {{ $c->umbral_bajo }}, INTERMEDIO &lt; {{ $c->umbral_intermedio }}</li>
                        @endforeach
                    </ul>
                </div>
            @endcan

            <div class="rounded-lg bg-white p-5 space-y-3">
                <h2 class="font-semibold">Perfiles F1 e Incidencias</h2>
                @if ($puedeRecepcionar)
                    <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.f1.csv', [$escuela, $periodo]) }}" class="grid gap-3 border-b pb-4 sm:grid-cols-3">
                        @csrf
                        <label class="text-sm">Fuente oficial <input name="fuente" required value="Oficina de Admisión" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Referencia <input name="referencia" required class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm">Fecha corte <input type="date" name="fecha_corte" required value="{{ now('America/Lima')->toDateString() }}" class="mt-1 block w-full rounded border-gray-300"></label>
                        <label class="text-sm sm:col-span-3">CSV F1 (<code>codigo_estudiante,dimension,puntaje,escala_min,escala_max,anio_ingreso</code>)
                            <textarea name="csv" rows="3" required class="mt-1 block w-full rounded border-gray-300"></textarea>
                        </label>
                        <div><x-secondary-button type="submit">Recepcionar F1 CSV</x-secondary-button></div>
                    </form>
                @endif
                @foreach ($perfiles as $p)
                    <div class="border-t pt-2 flex flex-wrap justify-between items-center text-sm gap-2">
                        <span>{{ $p->codigo_universitario }} · v{{ $p->version_actual }} · {{ $p->estado }}</span>
                        @if ($puedeGestionar)
                            <div class="flex gap-2">
                                @if ($p->estado === 'Pendiente confirmación')
                                    <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.f1.confirmar', [$escuela, $periodo, $p->id_estudiante]) }}">
                                        @csrf
                                        <input type="hidden" name="version" value="{{ $p->version_actual }}">
                                        <x-secondary-button type="submit">Confirmar F1</x-secondary-button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.f1.reevaluar', [$escuela, $periodo, $p->id_estudiante]) }}">
                                    @csrf
                                    <x-secondary-button type="submit">Reevaluar</x-secondary-button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
                @if ($incidencias->isNotEmpty())
                    <h3 class="font-medium pt-3">Incidencias</h3>
                    @foreach ($incidencias as $inc)
                        <p class="text-xs text-amber-800">[{{ $inc->tipo }} · {{ $inc->estado }}] {{ $inc->codigo_error }} — {{ $inc->detalle }}</p>
                    @endforeach
                @endif
            </div>

            <div class="rounded-lg bg-white p-5 space-y-3">
                <h2 class="font-semibold">Programas de Nivelación F2 / Cierre F3</h2>
                @foreach ($programas as $pr)
                    <div class="border-t pt-3 space-y-2 text-sm">
                        <div class="flex flex-wrap justify-between items-center gap-2">
                            <span><strong>{{ $pr->nombre }}</strong> ({{ $pr->dimension_nombre }}) · {{ $pr->estado }} · Cierres: {{ $pr->version_cierre ?? 0 }}</span>
                            @if ($puedeGestionar)
                                <div class="flex gap-2">
                                    @if ($pr->publicado_en === null)
                                        <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.programas.publicar', [$escuela, $periodo, $pr->id_programa]) }}">
                                            @csrf
                                            <x-secondary-button type="submit">Publicar F2</x-secondary-button>
                                        </form>
                                    @elseif ($pr->cierre_publicado_en === null)
                                        <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.programas.cierre', [$escuela, $periodo, $pr->id_programa]) }}">
                                            @csrf
                                            <x-secondary-button type="submit">Publicar Cierre F3</x-secondary-button>
                                        </form>
                                    @else
                                        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.nivelacion.gestion', [$pr->id_programa, 'informe']) }}">Descargar F3</a>
                                        <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.programas.cierre', [$escuela, $periodo, $pr->id_programa]) }}">
                                            @csrf
                                            <x-secondary-button type="submit">Reemitir F3</x-secondary-button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @if ($puedeRecepcionar && $pr->publicado_en !== null)
                            <form method="POST" action="{{ route('seguimiento-estudiante.nivelacion.gestion.programas.resultados', [$escuela, $periodo, $pr->id_programa]) }}" class="grid gap-2 rounded bg-gray-50 p-3 sm:grid-cols-3">
                                @csrf
                                <label class="text-xs">Fuente resultados <input name="fuente" required value="Evaluación Oficial" class="mt-1 block w-full rounded border-gray-300"></label>
                                <label class="text-xs">Referencia <input name="referencia" required class="mt-1 block w-full rounded border-gray-300"></label>
                                <label class="text-xs">Observado en <input type="datetime-local" name="observado_en" required class="mt-1 block w-full rounded border-gray-300"></label>
                                <label class="text-xs sm:col-span-3">CSV Resultados (<code>codigo_estudiante,criterio,nota_inicial,nota_final</code>)
                                    <textarea name="csv" rows="2" required class="mt-1 block w-full rounded border-gray-300"></textarea>
                                </label>
                                <div><x-secondary-button type="submit">Recepcionar resultados F3</x-secondary-button></div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-app-layout>
