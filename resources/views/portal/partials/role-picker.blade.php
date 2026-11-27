<span id="portal-active-role">Rol activo</span>
@if (count($roles) === 1)
    <span class="portal-home-role is-active">
        <x-app.icon name="profile" :size="17" />
        {{ config("portal.roles.{$activeRole}.label") }}
    </span>
@else
    <div class="portal-home-role-options" role="group" aria-labelledby="portal-active-role">
        @foreach ($roles as $role)
            @php($label = config("portal.roles.{$role}.label"))
            <button type="button" class="portal-home-role" aria-pressed="{{ $role === $activeRole ? 'true' : 'false' }}"
                :aria-pressed="(role === @js($role)).toString()" :aria-disabled="savingRole.toString()"
                @click="setRole(@js($role), @js($label))">
                <x-app.icon name="profile" :size="17" /> {{ $label }}
            </button>
        @endforeach
    </div>
@endif
