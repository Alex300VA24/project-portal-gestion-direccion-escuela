<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Seguimiento al Estudiante" />

    <section class="student-directory mx-auto max-w-5xl px-4 py-8 sm:px-6" aria-labelledby="expedientes">
        @if ($funcionesDocentes)
            <section class="mb-5 rounded-lg bg-white p-4">
                <h2 class="font-semibold">Mis funciones del período</h2>
                <h3>Tutoría</h3>
                @forelse ($funcionesDocentes['tutoria'] as $ambito)
                    <p>Habilitación de tutoría · {{ $ambito->escuela }} · {{ $ambito->periodo }}</p>
                @empty
                    <p>Sin habilitación vigente.</p>
                @endforelse
                <h3>Consejería por carga teórica</h3>
                @if ($funcionesDocentes['teoria'] === null)
                    <p>La fuente de Horarios no está disponible para verificar la carga docente.</p>
                @else
                @forelse ($funcionesDocentes['teoria'] as $ambito)
                    <p>Sección de consejería · {{ $ambito->curso }} · {{ $ambito->seccion }} · {{ $ambito->escuela }} · {{ $ambito->periodo }}</p>
                @empty
                    <p>Sin carga teórica confirmada en las secciones activas.</p>
                @endforelse
                @endif
            </section>
        @endif
        <div class="student-directory-heading">
            <div><h2 id="expedientes">Expedientes disponibles</h2><p>Expedientes en esta consulta: {{ $estudiantes->total() }}.</p></div>
            @canany(['seguimiento-estudiante.tutoria.view', 'seguimiento-estudiante.directorio.coordinacion'])
                <a class="student-secondary-action" href="{{ route('seguimiento-estudiante.directorio.exportar', ['q' => request('q')]) }}">Exportar CSV</a>
            @endcanany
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
