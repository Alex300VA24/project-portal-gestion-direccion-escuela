@isset($tesisNav)
    <div class="institution-notification" x-data="{ abierto: false }" @click.outside="abierto = false"
        @keydown.escape="if (abierto) { abierto = false; $refs.bell.focus(); }">
        <x-btn variant="icon" class="tz-bell" x-ref="bell" @click="abierto = !abierto"
            ::aria-expanded="abierto.toString()" aria-expanded="false" aria-controls="tz-avisos"
            :aria-label="'Notificaciones'.($tesisNav['noLeidas'] ? ', '.$tesisNav['noLeidas'].' sin leer' : '')">
            <x-portal.module-icon d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9m7.3 13a1.94 1.94 0 0 0 3.4 0" :size="20" />
            @if ($tesisNav['noLeidas'] > 0)
                <span class="tz-bell-count" aria-hidden="true">{{ $tesisNav['noLeidas'] }}</span>
            @endif
        </x-btn>
        <div id="tz-avisos" class="tz-pop institution-notification-panel" x-show="abierto" x-cloak x-transition.opacity>
            <header>
                <strong>Notificaciones</strong>
                @if ($tesisNav['noLeidas'] > 0)
                    <form method="POST" action="{{ route('tesis-proyecto-tesis.notificaciones.leer') }}">
                        @csrf
                        <button class="tz-link-btn" type="submit">Marcar todas como leídas</button>
                    </form>
                @endif
            </header>
            <ul>
                @forelse ($tesisNav['avisos'] as $aviso)
                    <li class="{{ $aviso['leida'] ? '' : 'is-new' }}">
                        <form method="POST" action="{{ route('tesis-proyecto-tesis.notificaciones.abrir') }}">
                            @csrf
                            <input type="hidden" name="n" value="{{ $aviso['token'] }}">
                            <button type="submit" class="tz-aviso">
                                <strong>{{ $aviso['titulo'] }}</strong>
                                <span class="tz-muted">{{ $aviso['mensaje'] }}</span>
                                <span class="tz-muted tz-small">{{ $aviso['fecha']->diffForHumans() }}{{ $aviso['leida'] ? '' : ' · sin leer' }} · Ir a la acción →</span>
                            </button>
                        </form>
                    </li>
                @empty
                    <li class="tz-muted">No tienes notificaciones.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endisset
