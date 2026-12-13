<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Lotes de Secretaría" />

    <section class="mx-auto max-w-5xl space-y-4 px-4 py-8 sm:px-6">
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.index') }}">Volver a expedientes</a>

        @if ($ambitos->isNotEmpty())
            <form method="POST" enctype="multipart/form-data" action="{{ route('seguimiento-estudiante.secretaria.lotes.guardar') }}"
                  class="space-y-4 rounded-lg bg-white p-5">
                @csrf
                <h2 class="font-semibold text-gray-900">Validar y guardar una revisión</h2>
                <p>Las notas se consultan en Matrículas. Utiliza el CSV de notas para completar o corregir registros.</p>
                <p>Usa la misma referencia de fuente, tipo, escuela y período para añadir una revisión al mismo lote.</p>
                <x-input-error :messages="$errors->all()" />
                <div>
                    <x-input-label for="ambito" value="Escuela y período" />
                    <select id="ambito" name="ambito" required class="rounded-md border-gray-300">
                        @foreach ($ambitos as $ambito)
                            @php($valorAmbito = $ambito->id_escuela.'-'.$ambito->id_periodo)
                            <option value="{{ $valorAmbito }}" @selected(old('ambito', $lote ? $lote->id_escuela.'-'.$lote->id_periodo : null) === $valorAmbito)>
                                {{ $ambito->escuela }} · {{ $ambito->periodo }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="tipo" value="Tipo de fuente" />
                    <select id="tipo" name="tipo" required class="rounded-md border-gray-300">
                        <option value="matriculas" @selected(old('tipo', $lote?->tipo) === 'matriculas')>Matrículas</option>
                        <option value="notas" @selected(old('tipo', $lote?->tipo) === 'notas')>Evaluaciones e historial</option>
                        <option value="asistencia" @selected(old('tipo', $lote?->tipo) === 'asistencia')>Asistencia</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="referencia" value="Referencia de origen del lote" />
                    <x-text-input id="referencia" name="referencia" class="w-full" required maxlength="150"
                                  :value="is_string(old('referencia')) ? old('referencia') : $lote?->referencia" />
                </div>
                <div>
                    <x-input-label for="fecha_corte" value="Fecha de corte" />
                    <x-text-input id="fecha_corte" name="fecha_corte" type="date" required
                                  :value="is_string(old('fecha_corte')) ? old('fecha_corte') : $revision?->fecha_corte" />
                </div>
                <div>
                    <x-input-label for="archivo" value="Archivo CSV de hasta 2 MB" />
                    <input id="archivo" name="archivo" type="file" accept=".csv,text/csv" required>
                </div>
                <label>Motivo si rectificas un lote confirmado
                    <input type="text" name="motivo_rectificacion" maxlength="1000" value="{{ old('motivo_rectificacion') }}">
                </label>
                <x-primary-button>Validar y guardar borrador</x-primary-button>
            </form>
        @else
            <p class="rounded-lg bg-white p-5">Tu cuenta aún no tiene un ámbito asignado de Secretaría.</p>
        @endif

        @if ($lote && $revision)
            <article class="space-y-3 rounded-lg bg-white p-5">
                <h2 class="font-semibold text-gray-900">{{ $lote->referencia }} · Revisión {{ $revision->version }}</h2>
                <p>{{ $lote->escuela }} · {{ $lote->periodo }} · Corte {{ $revision->fecha_corte }}</p>
                <p>{{ $resultado['aceptadas'] }} de {{ $resultado['filas'] }} filas con referencias verificadas.</p>
                @if (session('status'))
                    <p role="status" class="rounded bg-green-50 p-3 text-green-900">{{ session('status') }}</p>
                @endif
                @if ($resultado['matriculas']->isNotEmpty())
                    <h3>Conciliación de matrículas al validar esta revisión</h3>
                    <table>
                        <thead><tr><th>Fila CSV</th><th>Estudiante (ID)</th><th>Sección (ID)</th><th>Veces</th><th>Conciliación</th></tr></thead>
                        <tbody>
                            @foreach ($resultado['matriculas'] as $linea => $matricula)
                                <tr><td>{{ $linea }}</td><td>{{ $matricula['id_estudiante'] }}</td><td>{{ $matricula['id_seccion'] }}</td><td>{{ $matricula['times'] }}</td><td>{{ $matricula['conciliacion_matricula'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                @if ($resultado['notas']->isNotEmpty())
                    <h3>Conciliación con Matrículas al validar esta revisión</h3>
                    <table>
                        <thead><tr><th>Fila CSV</th><th>Estudiante (ID)</th><th>Sección (ID)</th><th>Evaluación</th><th>Nota recibida</th><th>Nota oficial</th><th>Resultado</th></tr></thead>
                        <tbody>
                            @foreach ($resultado['notas'] as $linea => $nota)
                                <tr><td>{{ $linea }}</td><td>{{ $nota['id_estudiante'] }}</td><td>{{ $nota['id_seccion'] }}</td><td>{{ $nota['unit'] }}</td><td>{{ $nota['value'] }}</td><td>{{ $nota['nota_oficial'] ?? 'Sin registrar' }}</td><td>{{ $nota['conciliacion'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
                @if ($resultado['tieneOriginal'])
                    <a class="underline" href="{{ route('seguimiento-estudiante.secretaria.lotes.original', [$lote->id_lote, $revision->version]) }}">Descargar CSV original</a>
                @else
                    <p>Esta revisión histórica conserva la huella del archivo.</p>
                @endif
                @if ($revision->motivo_rectificacion)
                    <p>Motivo de rectificación: {{ $revision->motivo_rectificacion }}</p>
                @endif
                @if ($revision->cancelado_en)
                    <p>Carga cancelada. Puedes revisar el archivo y presentar otra revisión.</p>
                @elseif ($revision->aplicado_en && $lote->tipo === 'notas')
                    <p>Notas confirmadas en Matrículas.</p>
                @elseif ($revision->aplicado_en && $lote->tipo === 'matriculas')
                    <p>Consolidado de matrículas aplicado al corte.</p>
                @elseif ($revision->aplicado_en)
                    <p>Consolidado de asistencia aplicado al corte.</p>
                @elseif ($revision->confirmado_en)
                    <p>Validación confirmada para entrega. Aplicación institucional pendiente.</p>
                @else
                    <p>Borrador en Seguimiento. La aplicación institucional está pendiente.</p>
                @endif
                @if ($resultado['puedeConfirmar'])
                    <form method="POST" action="{{ route('seguimiento-estudiante.secretaria.lotes.confirmar', [$lote->id_lote, $revision->version]) }}">
                        @csrf
                        @if ($lote->tipo === 'notas')
                            @if ($resultado['notas']->contains('conciliacion', 'Diferencia'))
                                <p role="alert">Hay notas distintas a las de Matrículas. Si continúas, las notas del CSV reemplazarán las oficiales que aparecen en la tabla.</p>
                                <x-primary-button name="decision" value="reemplazar">Continuar de todas formas</x-primary-button>
                            @else
                                <x-primary-button name="decision" value="confirmar">Confirmar notas</x-primary-button>
                            @endif
                            <button type="submit" name="decision" value="cancelar">Cancelar carga</button>
                        @else
                            <x-primary-button>Confirmar validación</x-primary-button>
                        @endif
                    </form>
                @endif
                @if ($resultado['cola'])
                    <div class="rounded border p-3 text-sm">
                        <p>
                            Cola de recálculo: <strong>{{ $resultado['cola']['estado'] }}</strong> ·
                            Procesados: {{ $resultado['cola']['procesados'] }} ·
                            Pendientes: {{ $resultado['cola']['pendientes'] }} ·
                            Con errores: {{ $resultado['cola']['errores'] }}
                        </p>
                        @if ($resultado['cola']['fallidos']->isNotEmpty())
                            <ul class="mt-2 list-disc pl-5 text-red-800">
                                @foreach ($resultado['cola']['fallidos'] as $fallido)
                                    <li>{{ $fallido->codigo_universitario }} ({{ $fallido->intentos }} intentos): {{ $fallido->ultimo_error }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($resultado['cola']['pendientes'] > 0 || $resultado['cola']['errores'] > 0)
                            <form method="POST" action="{{ route('seguimiento-estudiante.secretaria.lotes.reintentar', [$lote->id_lote, $revision->version]) }}" class="mt-2">
                                @csrf
                                <x-secondary-button type="submit">Reintentar pendientes o errores</x-secondary-button>
                            </form>
                        @endif
                    </div>
                @endif
                @if ($resultado['errores'])
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach (array_slice($resultado['errores'], 0, 50, true) as $fila => $mensajes)
                            <li>Fila {{ $fila }} · {{ implode(' ', $mensajes) }}</li>
                        @endforeach
                    </ul>
                    @if (count($resultado['errores']) > 50)
                        <p>Se muestran las primeras 50 de {{ count($resultado['errores']) }} filas con errores.</p>
                    @endif
                @endif
                <h3 class="font-medium">Historial de revisiones</h3>
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($versiones as $anterior)
                        <li>
                            <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.secretaria.lotes.mostrar', [$lote->id_lote, $anterior->version]) }}">
                                Revisión {{ $anterior->version }} · Corte {{ $anterior->fecha_corte }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                {{ $versiones->links() }}
            </article>
        @endif

        <section class="space-y-3 rounded-lg bg-white p-5">
            <h2 class="font-semibold">Mi historial de cambios de notas</h2>
            @forelse ($historialNotas as $registro)
                <details>
                    <summary>{{ $registro->responsable }} · {{ \Illuminate\Support\Carbon::parse($registro->registrado_en)->timezone('America/Lima')->format('d/m/Y H:i:s') }} (Lima) · {{ $registro->referencia }} · revisión {{ $registro->version }}</summary>
                    <ul>
                        @foreach (json_decode($registro->cambios, true) as $cambio)
                            <li>Fila {{ $cambio['fila'] }} · Estudiante {{ $cambio['estudiante'] }} · Sección {{ $cambio['seccion'] }} · {{ $cambio['evaluacion'] }} · Anterior: {{ $cambio['anterior'] ?? 'Sin registrar' }} · Nueva: {{ $cambio['nueva'] }}</li>
                        @endforeach
                    </ul>
                    <a class="underline" href="{{ route('seguimiento-estudiante.secretaria.lotes.original', [$registro->id_lote, $registro->version]) }}">Descargar CSV de este cambio</a>
                </details>
            @empty
                <p>Aún no tienes cambios en tus ámbitos actuales.</p>
            @endforelse
            {{ $historialNotas->links() }}
        </section>
        <div class="space-y-3 rounded-lg bg-white p-5">
            <h2 class="font-semibold text-gray-900">Borradores disponibles</h2>
            <ul class="divide-y">
                @forelse ($lotes as $registro)
                    <li class="py-2">
                        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.secretaria.lotes.mostrar', $registro->id_lote) }}">
                            {{ $registro->referencia }} · {{ $registro->escuela }} · {{ $registro->periodo }}
                        </a>
                    </li>
                @empty
                    <li>Aún no hay lotes guardados en tu ámbito.</li>
                @endforelse
            </ul>
            {{ $lotes->links() }}
        </div>
    </section>
</x-app-layout>
