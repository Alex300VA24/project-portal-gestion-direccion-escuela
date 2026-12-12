<div class="quality-page gh-ui gh-interface-page">
    @include('modules.gestion-horarios.ui-estilos')
    @include('modules.gestion-horarios.encabezado-interfaz', ['titulo' => 'Revisión', 'icono' => 'review'])
    @if ($error)
        <div class="quality-alert" role="alert">No se pudieron consultar las revisiones. Intente nuevamente o comuníquese con soporte.</div>
    @elseif ($contextoPendiente)
        <div class="quality-alert" role="status">No se encontró el plan de estudios.</div>
    @elseif (! $revisionDisponible)
        <div class="quality-alert" role="status">Registro de revisiones no disponible.</div>
    @elseif ($revisiones->total() === 0)
        <div class="quality-empty"><h2>No hay revisiones registradas</h2><p>Las solicitudes aparecerán aquí cuando una oferta necesite revisión.</p></div>
    @else
        <section class="quality-panel" aria-label="Revisiones pendientes">
            <p style="padding:1rem">Consulta de revisiones.</p>
            <div style="overflow-x:auto"><table style="width:100%; min-width:800px; text-align:left"><thead><tr><th>Periodo</th><th>Curso</th><th>Oferta</th><th>Motivo</th><th>Registrada</th><th>Horarios relacionados</th><th>Detalle</th></tr></thead><tbody>
                @foreach ($revisiones as $revision)
                    <tr wire:key="revision-{{ $revision->id_revision }}"><td>{{ $revision->periodo }}</td><td><span class="quality-code">{{ $revision->codigo_curso }}</span> {{ $revision->nombre }}</td><td>{{ $revision->tipo_oferta }} · {{ $revision->estado_oferta }}</td><td>{{ $revision->motivo }}</td><td>{{ \Illuminate\Support\Carbon::parse($revision->creada_en)->timezone('America/Lima')->format('d/m/Y H:i') }}</td><td>{{ $revision->estados_horario ? implode(', ', $revision->estados_horario) : 'Sin horario relacionado' }}</td><td><a class="quality-open-link" href="{{ route('gestion-horarios.oferta', ['periodo' => $revision->id_periodo, 'oferta' => $revision->id_oferta]) }}">Ver oferta</a></td></tr>
                @endforeach
            </tbody></table></div>
            {{ $revisiones->links() }}
        </section>
    @endif
</div>
