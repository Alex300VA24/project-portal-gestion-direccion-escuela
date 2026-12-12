<x-app-layout module="seguimiento-estudiante">
    <x-page-header title="Accesos de seguimiento" />
    <section class="mx-auto max-w-4xl space-y-4 p-6">
        @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
        @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
        <form method="GET">
            <label>ID de cuenta del portal <input type="number" min="1" name="cuenta" value="{{ $cuenta }}" required></label>
            <x-primary-button>Consultar</x-primary-button>
        </form>
        @if ($cuenta)
            <form method="POST" action="{{ route('seguimiento-estudiante.accesos.guardar') }}" class="space-y-3 rounded-lg bg-white p-5">
                @csrf
                <input type="hidden" name="cuenta" value="{{ $cuenta }}">
                <input type="hidden" name="revision" value="{{ $revision }}">
                <h2>Cuenta {{ $cuenta }} · revisión {{ $revision }}</h2>
                <p>Identidad académica vinculada: {{ $persona ?? 'sin vínculo' }}</p>
                @foreach ($ambitos as $tipo => $filas)
                    @foreach ($filas as $fila)
                        <p>{{ ucfirst($tipo) }} · {{ $fila->nombre }} ({{ $fila->id_escuela }}) · {{ $fila->codigo }} ({{ $fila->id_periodo }})</p>
                    @endforeach
                @endforeach
                <label>Acceso <select name="tipo">
                    @foreach (['identidad' => 'Identidad institucional', 'coordinacion' => 'Coordinación', 'secretaria' => 'Secretaría', 'tutoria' => 'Tutoría'] as $tipo => $nombre)
                        <option value="{{ $tipo }}">{{ $nombre }}</option>
                    @endforeach
                </select></label>
                <label>Cambio <select name="accion"><option value="alta">Vincular o habilitar</option><option value="baja">Revocar</option></select></label>
                <p>Para un ámbito, indica los identificadores de escuela y período.</p>
                <label>Escuela <input type="number" min="1" name="escuela"></label>
                <label>Período <input type="number" min="1" name="periodo"></label>
                <label>Motivo <input name="motivo" required minlength="5" maxlength="1000"></label>
                <x-primary-button>Registrar cambio</x-primary-button>
            </form>
            <h2>Historial de la cuenta</h2>
            @forelse ($historial as $fila)
                <p>{{ $fila->registrado_en }} · {{ $fila->operacion }} · responsable {{ $fila->actor }} · escuela {{ $fila->escuela }} · período {{ $fila->periodo }} · {{ $fila->motivo }}</p>
            @empty
                <p>Sin cambios registrados.</p>
            @endforelse
            {{ $historial->links() }}
        @endif
    </section>
</x-app-layout>
