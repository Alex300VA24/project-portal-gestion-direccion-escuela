<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Habilitación de tutores" />
    <section class="mx-auto max-w-5xl space-y-4 px-4 py-8 sm:px-6">
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.asignaciones.mostrar', [$idEscuela, $idPeriodo]) }}">Volver a asignaciones</a>
        <h2 class="font-semibold">{{ $ambito->escuela }} · {{ $ambito->periodo }}</h2>
        @if (session('status'))
            <p role="status" class="rounded-md bg-green-50 p-3 text-green-900">{{ session('status') }}</p>
        @endif
        <x-input-error :messages="$errors->all()" />
        <ul class="divide-y rounded-lg bg-white px-5">
            @forelse ($docentes as $docente)
                <li class="py-4">
                    <p class="font-medium">
                        {{ $docente->apellido_paterno }} {{ $docente->apellido_materno }}, {{ $docente->nombres }} · {{ $docente->codigo_docente }}
                    </p>
                    <p class="text-sm text-gray-700">
                        @if ($docente->es_coordinador)
                            Ejerce coordinación en este ámbito
                        @elseif ($docente->habilitado)
                            Habilitado para tutoría · tutorados activos: {{ $docente->tutorados_activos }}
                        @elseif (! $docente->id_usuario)
                            Sin cuenta vinculada al módulo
                        @else
                            No habilitado en este período
                        @endif
                    </p>
                    @if (! $docente->es_coordinador && ($docente->habilitado || $docente->id_usuario))
                        <form method="POST" action="{{ route('seguimiento-estudiante.asignaciones.tutores.guardar', [$idEscuela, $idPeriodo]) }}" class="mt-3 flex flex-wrap items-end gap-3">
                            @csrf
                            <input type="hidden" name="id_docente" value="{{ $docente->id_docente }}">
                            <input type="hidden" name="accion" value="{{ $docente->habilitado ? 'baja' : 'alta' }}">
                            <label class="text-sm">Motivo <input name="motivo" required minlength="5" maxlength="1000" class="rounded-md border-gray-300"></label>
                            <label class="text-sm">Respaldo <input name="respaldo" maxlength="255" class="rounded-md border-gray-300"></label>
                            <x-secondary-button type="submit">{{ $docente->habilitado ? 'Deshabilitar tutoría' : 'Habilitar tutoría' }}</x-secondary-button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="py-4 text-sm text-gray-600">No hay docentes activos registrados.</li>
            @endforelse
        </ul>
    </section>
</x-app-layout>
