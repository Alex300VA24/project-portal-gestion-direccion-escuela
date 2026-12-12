<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Accesos de seguimiento" />
    <section class="mx-auto max-w-4xl space-y-5 p-6">
        @foreach ($errors->all() as $error)<p role="alert" class="rounded bg-red-50 p-3 text-red-900">{{ $error }}</p>@endforeach
        @if (session('status'))<p role="status" class="rounded bg-green-50 p-3 text-green-900">{{ session('status') }}</p>@endif

        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-5">
            <label class="block flex-1 text-sm">
                Cuenta del portal
                <select name="cuenta" class="mt-1 block w-full rounded-md border-gray-300" required>
                    <option value="">Selecciona una cuenta</option>
                    @foreach ($cuentas as $item)
                        <option value="{{ $item->id }}" @selected((int) $cuenta === (int) $item->id)>
                            {{ $item->name }} ({{ $item->email }}) · {{ $item->id_persona ? 'Persona #'.$item->id_persona.($item->estado_institucional ? ' · '.$item->estado_institucional : '') : 'Sin vínculo' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <x-primary-button>Consultar</x-primary-button>
        </form>

        @if ($coordinaciones->isNotEmpty())
            <div class="rounded-lg bg-white p-5">
                <h2 class="font-semibold">Coordinaciones vigentes por ámbito</h2>
                <ul class="mt-2 space-y-1 text-sm text-gray-700">
                    @foreach ($coordinaciones as $coord)
                        <li>{{ $coord->escuela }} ({{ $coord->id_escuela }}) · {{ $coord->periodo }} ({{ $coord->id_periodo }}) — {{ $coord->nombres }} {{ $coord->apellido_paterno }} {{ $coord->apellido_materno }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($cuenta)
            <form method="POST" action="{{ route('seguimiento-estudiante.accesos.guardar') }}" class="space-y-3 rounded-lg bg-white p-5">
                @csrf
                <input type="hidden" name="cuenta" value="{{ $cuenta }}">
                <input type="hidden" name="revision" value="{{ $revision }}">
                <h2 class="font-semibold">Cuenta #{{ $cuenta }} · revisión {{ $revision }}</h2>
                <p class="text-sm text-gray-700">Identidad académica vinculada: {{ $persona ?? 'sin vínculo' }}</p>
                @foreach ($ambitos as $tipo => $filas)
                    @foreach ($filas as $fila)
                        <p class="text-sm">{{ ucfirst($tipo) }} · {{ $fila->nombre }} ({{ $fila->id_escuela }}) · {{ $fila->codigo }} ({{ $fila->id_periodo }})</p>
                    @endforeach
                @endforeach
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block text-sm">
                        Acceso
                        <select name="tipo" class="mt-1 block w-full rounded-md border-gray-300">
                            @foreach (['identidad' => 'Identidad institucional', 'coordinacion' => 'Coordinación', 'secretaria' => 'Secretaría', 'tutoria' => 'Tutoría'] as $tipo => $nombre)
                                <option value="{{ $tipo }}" @selected(old('tipo') === $tipo)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm">
                        Operación
                        <select name="accion" class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="alta" @selected(old('accion') === 'alta')>Vincular o habilitar</option>
                            <option value="relevo" @selected(old('accion') === 'relevo')>Relevar coordinación vigente (entrante)</option>
                            <option value="baja" @selected(old('accion') === 'baja')>Revocar</option>
                        </select>
                    </label>
                    <label class="block text-sm">
                        Escuela (para ámbitos)
                        <select name="escuela" class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="">Selecciona escuela</option>
                            @foreach ($escuelas as $escuela)
                                <option value="{{ $escuela->id_escuela }}" @selected((int) old('escuela') === (int) $escuela->id_escuela)>
                                    {{ $escuela->codigo }} · {{ $escuela->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm">
                        Período (para ámbitos)
                        <select name="periodo" class="mt-1 block w-full rounded-md border-gray-300">
                            <option value="">Selecciona período</option>
                            @foreach ($periodos as $periodo)
                                <option value="{{ $periodo->id_periodo }}" @selected((int) old('periodo') === (int) $periodo->id_periodo)>
                                    {{ $periodo->codigo }} ({{ $periodo->estado }})
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <label class="block text-sm">
                    Documento o referencia de respaldo (obligatorio en relevo de coordinación)
                    <input name="respaldo" maxlength="255" value="{{ old('respaldo') }}" class="mt-1 block w-full rounded-md border-gray-300" placeholder="Ej. Resolución Directoral N° 015-2026">
                </label>
                <label class="block text-sm">
                    Motivo
                    <input name="motivo" required minlength="5" maxlength="1000" value="{{ old('motivo') }}" class="mt-1 block w-full rounded-md border-gray-300">
                </label>
                <x-primary-button>Registrar cambio</x-primary-button>
            </form>

            <div class="rounded-lg bg-white p-5">
                <h2 class="font-semibold">Historial de la cuenta</h2>
                @forelse ($historial as $fila)
                    <p class="mt-2 border-t pt-2 text-sm">
                        {{ $fila->registrado_en }} · <strong>{{ $fila->operacion }}</strong> · responsable #{{ $fila->actor }}
                        @if ($fila->escuela) · escuela {{ $fila->escuela }} @endif
                        @if ($fila->periodo) · período {{ $fila->periodo }} @endif
                        @if ($fila->respaldo) · respaldo: {{ $fila->respaldo }} @endif
                        · {{ $fila->motivo }}
                    </p>
                @empty
                    <p class="mt-2 text-sm text-gray-600">Sin cambios registrados.</p>
                @endforelse
                {{ $historial->links() }}
            </div>
        @endif
    </section>
</x-app-layout>
