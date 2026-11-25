<x-app-layout module="seguimiento-estudiante">
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800">Seguimiento al Estudiante</h1>
    </x-slot>

    <section class="student-directory mx-auto max-w-5xl px-4 py-8 sm:px-6" aria-labelledby="expedientes">
        <div class="student-directory-heading">
            <div><h2 id="expedientes">Expedientes disponibles</h2><p>Consulta estudiantes por nombre o código universitario.</p></div>
            @can('seguimiento-estudiante.tutoria.view')
                <a class="student-secondary-action" href="{{ route('seguimiento-estudiante.directorio.exportar', ['q' => request('q')]) }}">Exportar CSV</a>
            @endcan
        </div>
        <form method="GET" action="{{ route('seguimiento-estudiante.index') }}" class="student-search">
            <label for="student-query">Nombre o código universitario</label>
            <div><input id="student-query" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Buscar estudiante"><button type="submit">Buscar</button></div>
        </form>
        <ul class="student-list divide-y divide-gray-200 rounded-lg bg-white">
            @forelse ($estudiantes as $estudiante)
                <li>
                    <a
                       href="{{ route('seguimiento-estudiante.expediente', $estudiante->id_estudiante) }}">
                        <span><strong>{{ $estudiante->nombres }} {{ $estudiante->apellido_paterno }} {{ $estudiante->apellido_materno }}</strong><small>{{ $estudiante->codigo_universitario }}</small></span>
                        <span aria-hidden="true"><x-portal.module-icon d="M5 12h14M13 6l6 6-6 6" :size="19" /></span>
                    </a>
                </li>
            @empty
                <li class="student-list-empty">{{ request()->filled('q') ? 'Sin coincidencias.' : 'Tu cuenta no tiene expedientes habilitados.' }}</li>
            @endforelse
        </ul>
        <div class="student-pagination">{{ $estudiantes->links() }}</div>
    </section>
</x-app-layout>
