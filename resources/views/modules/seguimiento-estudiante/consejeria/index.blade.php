<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Consejería académica" />
    <section class="mx-auto max-w-5xl space-y-5 px-4 py-8">
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.index') }}">Volver a expedientes</a>
        <x-input-error :messages="$errors->all()" />
        @if (session('status'))<p role="status" class="rounded bg-green-50 p-3 text-green-900">{{ session('status') }}</p>@endif

        @if ($docente && ! $turnos['disponible'])
            <p role="alert" class="rounded bg-amber-50 p-3 text-sm text-amber-900">{{ $turnos['motivo'] }}</p>
        @endif

        @if ($docente && $secciones && $secciones->isNotEmpty())
            <div class="rounded-lg bg-white p-5 space-y-3">
                <h2 class="font-semibold">Mi disponibilidad de consejería</h2>
                <p class="text-xs text-gray-600">Las franjas declaradas aquí son propias de consejería y no se cruzan con tus clases confirmadas de Horarios ni tus citas de Tutoría.</p>
                <form method="POST" action="{{ route('seguimiento-estudiante.consejeria.disponibilidad.guardar') }}" class="grid gap-3 sm:grid-cols-3">
                    @csrf
                    <input type="hidden" name="id_periodo" value="{{ $secciones->first()->id_periodo }}">
                    <label class="text-sm">Día
                        <select name="dia_semana" class="mt-1 block w-full rounded border-gray-300">
                            @foreach (['LUNES','MARTES','MIERCOLES','JUEVES','VIERNES','SABADO'] as $dia)
                                <option value="{{ $dia }}">{{ $dia }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm">Inicio <input type="time" name="hora_inicio" required class="mt-1 block w-full rounded border-gray-300"></label>
                    <label class="text-sm">Fin <input type="time" name="hora_fin" required class="mt-1 block w-full rounded border-gray-300"></label>
                    <label class="text-sm">Duración (min)
                        <select name="duracion_minutos" class="mt-1 block w-full rounded border-gray-300">
                            @foreach ([15,30,45,60] as $min)<option value="{{ $min }}">{{ $min }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-sm">Modalidad <input name="modalidad" value="Presencial" class="mt-1 block w-full rounded border-gray-300"></label>
                    <label class="text-sm">Lugar <input name="lugar" value="Sala de Consejería" class="mt-1 block w-full rounded border-gray-300"></label>
                    <div class="sm:col-span-3"><x-primary-button>Agregar franja</x-primary-button></div>
                </form>
                @foreach ($bloques as $b)
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <p>{{ $b->dia_semana }} · {{ substr($b->hora_inicio, 0, 5) }}–{{ substr($b->hora_fin, 0, 5) }} ({{ $b->duracion_minutos }} min)</p>
                        <form method="POST" action="{{ route('seguimiento-estudiante.consejeria.disponibilidad.desactivar', $b->id) }}">
                            @csrf
                            <x-secondary-button type="submit">Retirar franja</x-secondary-button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="rounded-lg bg-white p-5 space-y-3">
                <h2 class="font-semibold">Solicitudes de consejería en mis secciones</h2>
                @forelse ($solicitudesDocente as $sol)
                    <div class="border-t pt-3 text-sm">
                        <p><strong>{{ $sol->codigo_universitario }}</strong> · {{ $sol->estado }} · {{ $sol->descripcion }}</p>
                        @if ($sol->estado === 'Pendiente' && $turnos['turnos'] !== [])
                            <form method="POST" action="{{ route('seguimiento-estudiante.consejeria.reservar', $sol->id_solicitud) }}" class="mt-2 flex gap-2">
                                @csrf
                                <select name="fecha_hora" class="rounded border-gray-300">
                                    @foreach ($turnos['turnos'] as $t)
                                        <option value="{{ $t['fecha_hora'] }}">{{ $t['fecha_hora'] }} ({{ $t['duracion'] }} min)</option>
                                    @endforeach
                                </select>
                                <x-secondary-button type="submit">Reservar turno</x-secondary-button>
                            </form>
                        @endif
                        @if (in_array($sol->estado, ['Pendiente', 'Programada'], true))
                            <form method="POST" action="{{ route('seguimiento-estudiante.consejeria.cancelar', $sol->id_solicitud) }}" class="mt-2 flex flex-wrap gap-2">
                                @csrf
                                <input name="motivo" required minlength="5" maxlength="500" placeholder="Motivo de cancelación" class="rounded border-gray-300 text-sm">
                                <x-secondary-button type="submit">Cancelar consejería</x-secondary-button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-600">Sin solicitudes registradas.</p>
                @endforelse
            </div>

            @if (isset($grupales) && $grupales->isNotEmpty())
                <div class="rounded-lg bg-white p-5 space-y-3">
                    <h2 class="font-semibold">Sesiones grupales de consejería</h2>
                    @foreach ($grupales as $g)
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-2 text-sm">
                            <p>{{ $g->tema }} · {{ $g->estado }} · {{ \Illuminate\Support\Carbon::parse($g->fecha_hora)->setTimezone('America/Lima')->format('d/m/Y H:i') }} ({{ $g->duracion_minutos }} min)</p>
                            @if ($g->estado === 'Programada')
                                <form method="POST" action="{{ route('seguimiento-estudiante.consejeria.grupal.cancelar', $g->id) }}" class="flex gap-2">
                                    @csrf
                                    <input name="motivo" required minlength="5" maxlength="500" placeholder="Motivo de cancelación" class="rounded border-gray-300 text-sm">
                                    <x-secondary-button type="submit">Cancelar grupal</x-secondary-button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        @if ($estudiante)
            <div class="rounded-lg bg-white p-5 space-y-2">
                <h2 class="font-semibold">Mis solicitudes de consejería</h2>
                @forelse ($solicitudesEstudiante as $sol)
                    <p class="text-sm">{{ $sol->estado }} · {{ $sol->asunto }} · {{ $sol->descripcion }}</p>
                @empty
                    <p class="text-sm text-gray-600">No tienes solicitudes de consejería.</p>
                @endforelse
            </div>
        @endif
    </section>
</x-app-layout>
