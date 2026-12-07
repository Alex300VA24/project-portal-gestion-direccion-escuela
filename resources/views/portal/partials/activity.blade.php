@if ($notices->isEmpty())
    <p class="portal-overview-empty">Por ahora no tienes novedades en los módulos de este rol.</p>
@else
    <ul class="portal-overview-list">
        @foreach ($notices as ['notice' => $notice, 'module' => $module])
            @php($date = \Illuminate\Support\Carbon::parse($notice->creada_en))
            <li class="portal-overview-entry">
                <span class="institution-card-icon"><x-portal.module-icon :d="$module['icon']" :size="20" /></span>
                <div>
                    <div class="portal-activity-meta">
                        <span>{{ $module['name'] }}</span>
                        <time datetime="{{ $date->toIso8601String() }}">{{ $date->locale('es')->isoFormat('D MMM YYYY') }}</time>
                        @if (!$notice->leida_en)<x-status-pill>Sin leer</x-status-pill>@endif
                    </div>
                    <h3>{{ $notice->titulo }}</h3>
                    <p>{{ $notice->mensaje }}</p>
                </div>
            </li>
        @endforeach
    </ul>
@endif
