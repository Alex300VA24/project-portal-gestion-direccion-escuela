<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Corte y alertas SAT" />
    <section class="mx-auto max-w-5xl space-y-5 px-4 py-8">
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.asignaciones.mostrar', [$escuela, $periodo]) }}">Volver a asignaciones</a>
        <h2 class="font-semibold">{{ $ambito->escuela }} · {{ $ambito->periodo }}</h2>
        <x-input-error :messages="$errors->all()" />
        @if (session('status'))<p role="status" class="rounded bg-green-50 p-3 text-green-900">{{ session('status') }}</p>@endif

        <form action="{{ route('seguimiento-estudiante.sat.aprobar', [$escuela, $periodo]) }}" method="POST" class="grid gap-3 rounded-lg bg-white p-5 sm:grid-cols-2">
            @csrf
            <input type="hidden" name="revision" value="{{ $vigente->revision ?? 0 }}">
            <label>Fecha del corte <input name="corte" type="date" value="{{ old('corte', $vigente->corte ?? '') }}" required></label>
            <label>Referencia de aprobación <input name="fuente" maxlength="500" value="{{ old('fuente') }}" required></label>
            @php($reglas = json_decode($vigente->reglas ?? '{}', true))
            @foreach (['critica'=>'Nota inferior para riesgo alto','preventiva'=>'Nota inferior para prevención','min_parciales'=>'Parciales requeridos','vigencia'=>'Días de vigencia','ausencia'=>'Porcentaje mínimo de faltas','repeticion_preventiva'=>'Intentos para prevención','repeticion_alta'=>'Intentos para prioridad alta','repeticion_critica'=>'Intentos para prioridad crítica'] as $campo=>$etiqueta)
                <label>{{ $etiqueta }} <input type="number" step="any" name="{{ $campo }}" value="{{ old($campo, $reglas[$campo] ?? '') }}" required></label>
            @endforeach
            <div class="sm:col-span-2">
                <x-primary-button>Aprobar criterios y evaluar</x-primary-button>
            </div>
        </form>

        <div class="space-y-2 rounded-lg bg-white p-5">
            <h2 class="font-semibold">Historial de criterios</h2>
            @forelse ($historial as $item)
                <details><summary>Corte {{ $item->corte }} · revisión {{ $item->revision }} · {{ $item->fuente }}</summary>
                    <p class="text-sm text-gray-700">Aprobado por cuenta {{ $item->aprobado_por }} el {{ $item->aprobado_en }}</p>
                    <dl class="text-sm">@foreach (json_decode($item->reglas, true) as $nombre=>$valor)<dt class="font-medium">{{ $nombre }}</dt><dd>{{ $valor }}</dd>@endforeach</dl>
                </details>
            @empty
                <p>Pendiente de criterios aprobados para este período.</p>
            @endforelse
            {{ $historial->links() }}
        </div>

        <div class="space-y-3 rounded-lg bg-white p-5">
            <h2 class="font-semibold">Alertas del período</h2>
            @forelse ($alertas as $alerta)
                <article class="rounded border p-4">
                    <p class="font-medium">
                        {{ $alerta->codigo_universitario }} · sección {{ $alerta->id_seccion }} · {{ $alerta->senal }} ({{ $alerta->nivel ?? $alerta->parametro }}) · {{ $alerta->estado }}
                        @if ($alerta->requiere_revision)
                            <span class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-900">Requiere nueva revisión</span>
                        @endif
                    </p>
                    <p class="text-sm text-gray-700">Valor detectado: {{ $alerta->valor_detectado ?? 'sin dato' }}</p>
                    @if ($alerta->estado === 'Abierta')
                        <form action="{{ route('seguimiento-estudiante.sat.resolver', [$escuela, $periodo, $alerta->id_alerta]) }}" method="POST" class="mt-2 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="hidden" name="evaluacion" value="{{ $alerta->id_evaluacion }}">
                            <label class="text-sm">Decisión <select name="estado" class="rounded border-gray-300"><option>Atendida</option><option>Descartada</option></select></label>
                            <label class="text-sm">Motivo <input name="motivo" minlength="5" maxlength="1000" required class="rounded border-gray-300"></label>
                            <x-primary-button>Registrar decisión</x-primary-button>
                        </form>
                    @else
                        <p class="text-sm text-gray-700">{{ $alerta->motivo }} · cuenta {{ $alerta->resuelto_por ?? 'automático' }} · {{ $alerta->cerrada_en }}</p>
                    @endif
                </article>
            @empty
                <p>Sin alertas registradas para este ámbito.</p>
            @endforelse
            {{ $alertas->links() }}
        </div>

        <div class="space-y-3 rounded-lg bg-white p-5">
            <h2 class="font-semibold">Trayectoria, continuidad y expediente longitudinal</h2>
            <form action="{{ route('seguimiento-estudiante.sat.continuidad.automatica', [$escuela, $periodo]) }}" method="POST" class="flex flex-wrap items-end gap-3 rounded border bg-gray-50 p-3">
                @csrf
                <label class="text-sm">Corte oficial de continuidad
                    <input type="date" name="corte" value="{{ old('corte', $vigente->corte ?? now('America/Lima')->toDateString()) }}" required class="mt-1 block rounded border-gray-300">
                </label>
                <x-primary-button>Detectar continuidad automática</x-primary-button>
                @if (!empty($tandaContinuidad))
                    <span class="text-xs text-gray-700">
                        Última tanda ({{ $tandaContinuidad['corte'] }}): {{ $tandaContinuidad['estado'] }} ·
                        procesados {{ $tandaContinuidad['procesados'] }}, pendientes {{ $tandaContinuidad['pendientes'] }}, errores {{ $tandaContinuidad['errores'] }} ·
                        cobertura activos {{ $tandaContinuidad['cobertura']['estudiantes_activos'] ?? 0 }}
                        @if (! ($tandaContinuidad['fuente_completa'] ?? false))
                            ({{ $tandaContinuidad['motivo_incompleto'] ?? 'fuente incompleta' }})
                        @endif
                    </span>
                @endif
            </form>
            @forelse ($estudiantes as $est)
                <article class="rounded border p-4 space-y-2">
                    <p class="font-medium">{{ $est->codigo_universitario }} · {{ $est->nombres }} {{ $est->apellido_paterno }} {{ $est->apellido_materno }}</p>
                    <p class="text-sm text-gray-700">
                        Trayectoria: {{ $est->trayectoria ?? 'Sin calcular' }} ·
                        Continuidad: {{ $est->continuidad ?? 'Sin verificar' }} ·
                        Expediente longitudinal: {{ $est->ciclo_longitudinal ?? 'ACTIVO' }} (rev. {{ $est->revision_longitudinal ?? 0 }})
                    </p>
                    <details>
                        <summary class="cursor-pointer text-sm text-indigo-700">Evaluar continuidad desde Matrículas</summary>
                        <form action="{{ route('seguimiento-estudiante.sat.continuidad', [$escuela, $periodo]) }}" method="POST" class="mt-2 grid gap-2 sm:grid-cols-2">
                            @csrf
                            <input type="hidden" name="id_estudiante" value="{{ $est->id_estudiante }}">
                            <label class="text-sm">Fuente completa
                                <select name="fuente_completa" class="rounded border-gray-300">
                                    <option value="1">Sí (consulta completa)</option>
                                    <option value="0">No (datos parciales)</option>
                                </select>
                            </label>
                            <label class="text-sm">Causa oficial
                                <select name="sin_causa_oficial" class="rounded border-gray-300">
                                    <option value="1">Sin causa oficial</option>
                                    <option value="0">Tiene causa oficial</option>
                                </select>
                            </label>
                            <label class="text-sm">Detalle causa oficial <input name="causa_oficial" maxlength="255" class="rounded border-gray-300"></label>
                            <label class="text-sm">Motivo rectificación <input name="motivo_rectificacion" maxlength="1000" placeholder="Obligatorio si rectifica" class="rounded border-gray-300"></label>
                            <label class="text-sm">Referencia documental <input name="referencia_documento" maxlength="250" placeholder="Ej. RES-015-2026" class="rounded border-gray-300"></label>
                            <label class="text-sm">Fecha de observación <input type="datetime-local" name="observado_en" value="{{ now('America/Lima')->format('Y-m-d\TH:i') }}" required class="rounded border-gray-300"></label>
                            <label class="text-sm sm:col-span-2">Fuente / referencia <input name="fuente" value="GestionMatriculas" required maxlength="255" class="rounded border-gray-300"></label>
                            <div class="sm:col-span-2"><x-secondary-button type="submit">Registrar continuidad</x-secondary-button></div>
                        </form>
                    </details>
                    <details>
                        <summary class="cursor-pointer text-sm text-indigo-700">Cerrar o rectificar expediente longitudinal</summary>
                        <form action="{{ route('seguimiento-estudiante.sat.expediente', [$escuela, $periodo, $est->id_estudiante]) }}" method="POST" class="mt-2 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="hidden" name="revision" value="{{ $est->revision_longitudinal ?? 0 }}">
                            <label class="text-sm">Acción
                                <select name="accion" class="rounded border-gray-300">
                                    <option value="cerrar">Cerrar expediente</option>
                                    <option value="rectificar">Rectificar y reabrir</option>
                                </select>
                            </label>
                            <label class="text-sm">Motivo <input name="motivo" required minlength="5" maxlength="1000" class="rounded border-gray-300"></label>
                            <label class="text-sm">Respaldo <input name="respaldo" maxlength="255" class="rounded border-gray-300"></label>
                            <x-secondary-button type="submit">Aplicar estado</x-secondary-button>
                        </form>
                    </details>
                </article>
            @empty
                <p>Sin estudiantes activos en esta escuela.</p>
            @endforelse
            {{ $estudiantes->links() }}
        </div>
    </section>
</x-app-layout>
