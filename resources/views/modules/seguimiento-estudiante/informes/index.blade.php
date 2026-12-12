<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Informes F7, Calidad y Piloto Predictivo" />
    <section class="mx-auto max-w-6xl space-y-6 px-4 py-8">
        <a class="text-indigo-700 underline" href="{{ route('seguimiento-estudiante.index') }}">Volver a expedientes</a>
        <x-input-error :messages="$errors->all()" />
        @if (session('status'))<p role="status" class="rounded bg-green-50 p-3 text-green-900">{{ session('status') }}</p>@endif

        @if ($escuela && $periodo)
            <div class="rounded-lg bg-white p-5 space-y-3">
                <h2 class="font-semibold">Informes F7 del período</h2>
                @foreach ($informes as $inf)
                    <div class="border-t pt-2 flex flex-wrap justify-between items-center text-sm gap-2">
                        <span><strong>{{ $inf->tipo }}</strong> · {{ $inf->nombres }} {{ $inf->apellido_paterno }} · v{{ $inf->version }} · {{ $inf->estado }}</span>
                        @can('seguimiento-estudiante.f7.consolidar')
                            @if ($inf->estado === 'Presentado')
                                <form method="POST" action="{{ route('seguimiento-estudiante.informes.revisar', $inf->id) }}" class="flex gap-2">
                                    @csrf
                                    <select name="decision" class="rounded border-gray-300"><option value="Recibido">Recibir</option><option value="Observado">Observar</option></select>
                                    <input name="observacion" placeholder="Observación" class="rounded border-gray-300">
                                    <x-secondary-button type="submit">Revisar</x-secondary-button>
                                </form>
                            @endif
                        @endcan
                    </div>
                @endforeach
            </div>

            @can('seguimiento-estudiante.indicadores.sincronizar')
                <div class="rounded-lg bg-white p-5 space-y-3">
                    <h2 class="font-semibold">Indicadores de origen M01.04 hacia Calidad</h2>
                    <ul class="text-sm space-y-1">
                        @foreach ($origenIndicadores as $ind)
                            <li>{{ $ind['codigo'] }}: {{ $ind['numerador'] ?? '—' }} / {{ $ind['denominador'] ?? '—' }} ({{ $ind['observacion'] }})</li>
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('seguimiento-estudiante.informes.calidad.sincronizar', [$escuela, $periodo]) }}">
                        @csrf
                        <x-primary-button>Sincronizar con Calidad</x-primary-button>
                    </form>
                </div>
            @endcan

            @if ($ultimoPiloto)
                <div class="rounded-lg bg-white p-5 text-sm">
                    <h2 class="font-semibold">Última corrida del piloto predictivo (Modo sombra)</h2>
                    <p>Estado: {{ $ultimoPiloto->estado }} @if ($ultimoPiloto->razon_insuficiencia) · Motivo: {{ $ultimoPiloto->razon_insuficiencia }} @endif</p>
                </div>
            @endif
        @endif
    </section>
</x-app-layout>
