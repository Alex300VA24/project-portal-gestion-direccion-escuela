<section class="portal-home-context-panel institution-panel" aria-labelledby="portal-coverage-{{ $roleIndex }}"
    x-show="role === @js($role)" @if ($role !== $activeRole) x-cloak @endif>
    <h2 id="portal-coverage-{{ $roleIndex }}">Acceso por área</h2>
    <div class="portal-home-coverage">
        @foreach ($data['coverage'] as $area)
            <x-progress-row :label="$area['name']" :value="$area['enabled']" :total="$area['total']"
                segmented :segments="$area['segments']" />
        @endforeach
    </div>
</section>
