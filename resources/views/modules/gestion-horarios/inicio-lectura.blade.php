<section class="quality-page gh-ui gh-lectura-page">
    @include('modules.gestion-horarios.ui-estilos')
    <x-page-header :title="(auth()->user()->hasRole('profesor','web') ? 'Mi espacio docente' : 'Consulta académica')" />

    <div class="gh-lectura-cards" style="align-items:stretch">
        @php
            $opciones = [
                ['gestion-horarios.consulta-publicados','Horarios publicados','Horarios por ciclo y sección.'],
                ['gestion-horarios.panel','Panel de ambientes','Aulas y laboratorios.'],
            ];
            if(auth()->user()->hasRole('profesor','web')) array_unshift($opciones,
                ['gestion-horarios.mi-horario','Mi horario','Consulte y descargue las clases asignadas a su cuenta.'],
                ['gestion-horarios.mi-disponibilidad','Mi disponibilidad','Revise sus asignaciones y franjas declaradas.']);
        @endphp
        @foreach($opciones as [$ruta,$titulo,$detalle])
            <article class="quality-panel gh-lectura-card">
                <h2>{{ $titulo }}</h2><p>{{ $detalle }}</p>
                <a class="institutional-primary" style="margin-top:auto" href="{{ route($ruta) }}">Consultar</a>
            </article>
        @endforeach
    </div>
</section>
