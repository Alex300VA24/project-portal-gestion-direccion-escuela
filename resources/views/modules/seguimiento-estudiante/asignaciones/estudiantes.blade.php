<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Asignaciones de tutoría" />
    <section class="mx-auto max-w-5xl space-y-4 px-4 py-8 sm:px-6">
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.asignaciones.index') }}">Volver a escuelas y períodos</a>
        <h2 class="font-semibold">{{ $ambito->escuela }} · {{ $ambito->periodo }}</h2>
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.asignaciones.tutores', [$idEscuela, $idPeriodo]) }}">Habilitar tutores</a>
        @can('seguimiento-estudiante.sat.gestionar')
            <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.sat.mostrar', [$idEscuela, $idPeriodo]) }}">Corte y alertas SAT</a>
        @endcan
        @can('seguimiento-estudiante.tutoria.causas.gestionar')
            <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.asignaciones.causas', [$idEscuela, $idPeriodo]) }}">Catálogo de causas</a>
        @endcan
        @php($causasCierre = collect($vigente['causas'] ?? [])->where('habilitada', true))
        @if (session('status'))
            <p role="status" class="rounded-md bg-green-50 p-3 text-green-900">{{ session('status') }}</p>
        @endif
        <x-input-error :messages="$errors->all()" />
        <details class="rounded-lg bg-white p-5">
            <summary class="cursor-pointer font-semibold text-indigo-700">Asignación automática y configuración del ámbito</summary>
            <div class="mt-3 space-y-4 text-sm">
                <form method="POST" action="{{ route('seguimiento-estudiante.asignaciones.configuracion', [$idEscuela, $idPeriodo]) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="revision" value="{{ $propuestaAuto['config']->revision }}">
                    <label>Programada
                        <select name="asignacion_automatica" class="rounded border-gray-300">
                            <option value="0" @selected(! $propuestaAuto['config']->asignacion_automatica)>Desactivada</option>
                            <option value="1" @selected($propuestaAuto['config']->asignacion_automatica)>Activa</option>
                        </select>
                    </label>
                    <label>Capacidad tutor <input type="number" min="1" max="100" name="capacidad_tutor" value="{{ $propuestaAuto['config']->capacidad_tutor }}" class="w-20 rounded border-gray-300"></label>
                    <label>Plazo F6-B (días) <input type="number" min="1" max="90" name="plazo_derivacion_dias" value="{{ $propuestaAuto['config']->plazo_derivacion_dias }}" class="w-20 rounded border-gray-300"></label>
                    <x-secondary-button type="submit">Guardar configuración</x-secondary-button>
                </form>

                @if ($propuestaAuto['asignaciones'] !== [])
                    <form method="POST" action="{{ route('seguimiento-estudiante.asignaciones.automatica.confirmar', [$idEscuela, $idPeriodo]) }}" class="space-y-2">
                        @csrf
                        <input type="hidden" name="firma" value="{{ $propuestaAuto['firma'] }}">
                        <p class="font-medium">Propuesta ({{ count($propuestaAuto['asignaciones']) }} elegible(s)):</p>
                        <ul class="list-disc pl-5">
                            @foreach ($propuestaAuto['asignaciones'] as $prop)
                                <li>{{ $prop['codigo_universitario'] }} ({{ $prop['etiqueta_prioridad'] }}) → {{ $prop['codigo_docente'] }}</li>
                            @endforeach
                        </ul>
                        <x-primary-button>Confirmar asignación automática</x-primary-button>
                    </form>
                @else
                    <p>Sin estudiantes elegibles pendientes de asignación automática.</p>
                @endif
                @if ($propuestaAuto['pendientes'] !== [])
                    <p class="text-amber-800">Sin cupo disponible: {{ count($propuestaAuto['pendientes']) }} estudiante(s).</p>
                @endif
            </div>
        </details>
        @if ($pendientesCanalizacion->isNotEmpty())
            <div class="rounded-lg bg-white p-5 space-y-2 text-sm">
                <h3 class="font-semibold">Casos pendientes de canalización</h3>
                @foreach ($pendientesCanalizacion as $caso)
                    <div class="flex items-center justify-between border-t pt-2">
                        <span>{{ $caso->clave }} · {{ $caso->codigo_universitario }} · {{ $caso->estado }}</span>
                        <form method="POST" action="{{ route('seguimiento-estudiante.asignaciones.canalizar', [$idEscuela, $idPeriodo, $caso->id]) }}">
                            @csrf
                            <x-secondary-button type="submit">Canalizar a Tutoría</x-secondary-button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
        @if ($cambiosTutor->isNotEmpty())
            <div class="rounded-lg bg-white p-5 space-y-2 text-sm">
                <h3 class="font-semibold">Solicitudes de cambio de tutor</h3>
                @foreach ($cambiosTutor as $cambio)
                    <form method="POST" action="{{ route('seguimiento-estudiante.asignaciones.cambio-tutor.resolver', [$idEscuela, $idPeriodo, $cambio->id]) }}" class="space-y-2 border-t pt-2">
                        @csrf
                        <p>{{ $cambio->codigo_universitario }} · {{ $cambio->motivo }}</p>
                        <div class="flex flex-wrap gap-2">
                            <select name="decision" class="rounded border-gray-300"><option value="Aprobada">Aprobar</option><option value="Rechazada">Rechazar</option></select>
                            <select name="id_docente" class="rounded border-gray-300">
                                <option value="">Tutor reemplazo</option>
                                @foreach ($tutores as $t)<option value="{{ $t->id_docente }}">{{ $t->codigo_docente }}</option>@endforeach
                            </select>
                            <input name="motivo" required minlength="5" placeholder="Motivo" class="rounded border-gray-300">
                            <x-secondary-button type="submit">Resolver cambio</x-secondary-button>
                        </div>
                    </form>
                @endforeach
            </div>
        @endif
        @if ($tutores->isEmpty())
            <p class="rounded-lg bg-white p-5">Todavía no hay docentes habilitados para esta escuela y período.</p>
        @endif
        <ul class="divide-y rounded-lg bg-white px-5">
            @forelse ($estudiantes as $estudiante)
                <li class="py-4">
                    <p class="font-medium">{{ $estudiante->nombres }} {{ $estudiante->apellido_paterno }} {{ $estudiante->apellido_materno }}</p>
                    <p>{{ $estudiante->codigo_universitario }} · {{ $estudiante->codigo_docente ? 'Tutor '.$estudiante->codigo_docente : 'Sin tutor asignado' }}</p>
                    @if ($estudiante->revision_pendiente)
                        <p class="text-sm text-amber-800">Cierre sin relevo. Coordinación debe revisar el caso y asignar un tutor manualmente.</p>
                    @elseif ($estudiante->id_asignacion && ! $estudiante->tutoria_vigente)
                        <p class="text-sm text-amber-800">La asignación no está vigente o el docente perdió la habilitación. Revisa el caso antes de confirmar otra cita.</p>
                    @endif
                    @if ($tutores->isNotEmpty())
                        <details class="mt-2" @if ($errors->any() && old('id_estudiante') === (string) $estudiante->id_estudiante) open @endif>
                            <summary class="cursor-pointer font-medium text-indigo-700">{{ $estudiante->id_asignacion ? 'Reasignar tutor' : 'Asignar tutor' }}</summary>
                            <form method="POST" action="{{ route('seguimiento-estudiante.asignaciones.guardar', [$idEscuela, $idPeriodo]) }}" class="mt-3 space-y-3">
                                @csrf
                                <input type="hidden" name="id_estudiante" value="{{ $estudiante->id_estudiante }}">
                                <input type="hidden" name="id_asignacion" value="{{ $estudiante->id_asignacion ?? 0 }}">
                                <div>
                                    <x-input-label for="tutor_{{ $estudiante->id_estudiante }}" value="Docente habilitado" />
                                    <select id="tutor_{{ $estudiante->id_estudiante }}" name="id_docente" required class="rounded-md border-gray-300">
                                        <option value="">Selecciona un docente</option>
                                        @foreach ($tutores as $tutor)
                                            <option value="{{ $tutor->id_docente }}" @disabled($tutor->codigo_docente === $estudiante->codigo_docente)>
                                                {{ $tutor->apellido_paterno }} {{ $tutor->apellido_materno }}, {{ $tutor->nombres }} · {{ $tutor->codigo_docente }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="motivo_{{ $estudiante->id_estudiante }}" value="Motivo" />
                                    <textarea id="motivo_{{ $estudiante->id_estudiante }}" name="motivo" required minlength="5" maxlength="1000"
                                              class="block w-full rounded-md border-gray-300">{{ old('id_estudiante') === (string) $estudiante->id_estudiante && is_string(old('motivo')) ? old('motivo') : '' }}</textarea>
                                </div>
                                <x-primary-button>Guardar asignación</x-primary-button>
                            </form>
                        </details>
                    @endif
                    @if ($estudiante->id_asignacion && $causasCierre->isNotEmpty())
                        <details class="mt-2">
                            <summary class="cursor-pointer font-medium text-indigo-700">Cerrar asignación con causa</summary>
                            <form method="POST" action="{{ route('seguimiento-estudiante.asignaciones.finalizar', [$idEscuela, $idPeriodo]) }}" class="mt-3 space-y-3">
                                @csrf
                                <input type="hidden" name="id_estudiante" value="{{ $estudiante->id_estudiante }}">
                                <input type="hidden" name="id_asignacion" value="{{ $estudiante->id_asignacion }}">
                                <input type="hidden" name="version_causa" value="{{ $vigente['version'] }}">
                                <label class="block text-sm text-gray-800">
                                    Causa vigente
                                    <select name="causa" required class="block rounded-md border-gray-300">
                                        <option value="">Selecciona una causa</option>
                                        @foreach ($causasCierre as $causa)
                                            <option value="{{ $causa['codigo'] }}">{{ $causa['nombre'] }}{{ $causa['efecto'] === 'REASIGNAR' ? ' (exige reemplazo)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-sm text-gray-800">
                                    Docente de reemplazo (si la causa lo exige)
                                    <select name="reemplazo" class="block rounded-md border-gray-300">
                                        <option value="">Sin reemplazo</option>
                                        @foreach ($tutores as $tutor)
                                            <option value="{{ $tutor->id_docente }}" @disabled($tutor->codigo_docente === $estudiante->codigo_docente)>
                                                {{ $tutor->apellido_paterno }}, {{ $tutor->nombres }} · {{ $tutor->codigo_docente }}
                                            </option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="block text-sm text-gray-800">
                                    Motivo
                                    <textarea name="motivo" required minlength="10" maxlength="1000" class="block w-full rounded-md border-gray-300"></textarea>
                                </label>
                                <p class="text-sm text-gray-700">Las solicitudes abiertas quedarán pendientes. Las citas programadas con este tutor se cancelarán.</p>
                                <x-secondary-button type="submit">Finalizar asignación</x-secondary-button>
                            </form>
                        </details>
                    @endif
                </li>
            @empty
                <li class="py-4">Esta escuela no tiene estudiantes activos registrados.</li>
            @endforelse
        </ul>
        {{ $estudiantes->links() }}
    </section>
</x-app-layout>
