@extends('modules.tesis-proyecto-tesis.layout')

@section('contenido')
    <x-page-header title="Datos generales del proyecto (F1)">
        <x-slot:beforeTitle>
            <p class="tz-crumb"><a href="{{ route('tesis-proyecto-tesis.alumno.panel') }}">Inicio</a> › Mi proyecto</p>
        </x-slot:beforeTitle>
        <x-slot:actions>
            @if ($proyecto->id_archivo_documento)
                <a class="tz-btn tz-btn-secondary" href="{{ route('tesis-proyecto-tesis.archivos.descargar', ['proyecto', $proyecto->uuid]) }}" target="_blank" rel="noopener">Ver documento F1 (PDF)</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('modules.tesis-proyecto-tesis.partials.ficha')

    @include('modules.tesis-proyecto-tesis.partials.detalle-f1')
@endsection
