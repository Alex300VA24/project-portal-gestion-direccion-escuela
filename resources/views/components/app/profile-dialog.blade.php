@props(['user'])

<dialog id="institution-profile-dialog" class="institution-reading-dialog institution-profile-dialog"
    aria-labelledby="institution-profile-title"
    x-data="profileEditor(@js($user->only('name', 'email')))"
    @portal-open-profile.window="open()" @click.self="if (!saving) $el.close()"
    @cancel="if (saving) $event.preventDefault()">
    <div class="institution-reading-panel">
        <header>
            <h2 id="institution-profile-title">Mi perfil</h2>
            <x-btn variant="icon" @click="$el.closest('dialog').close()" ::disabled="saving" aria-label="Cerrar">
                <x-app.icon name="close" :size="20" />
            </x-btn>
        </header>
        <form method="POST" action="{{ route('profile.update') }}" class="institution-profile-form"
            @submit.prevent="save($el)" :aria-busy="saving.toString()">
            @csrf
            @method('PATCH')

            <div class="institution-profile-field">
                <label for="institution-profile-name">Nombre completo</label>
                <input id="institution-profile-name" name="name" x-model="draft.name" value="{{ $user->name }}"
                    autocomplete="name" maxlength="255" required autofocus :readonly="saving" x-ref="name"
                    :aria-invalid="Boolean(errors.name).toString()" aria-describedby="institution-profile-name-error">
                <p id="institution-profile-name-error" x-cloak x-show="errors.name" x-text="errors.name?.[0]"></p>
            </div>
            <div class="institution-profile-field">
                <label for="institution-profile-email">Correo electrónico</label>
                <input id="institution-profile-email" name="email" type="email" x-model="draft.email" value="{{ $user->email }}"
                    autocomplete="username" maxlength="255" required :readonly="saving" x-ref="email"
                    :aria-invalid="Boolean(errors.email).toString()" aria-describedby="institution-profile-email-error">
                <p id="institution-profile-email-error" x-cloak x-show="errors.email" x-text="errors.email?.[0]"></p>
            </div>

            <p class="institution-profile-error" role="alert" x-cloak x-show="error" x-text="error"></p>
            <p class="institution-profile-status" role="status" x-cloak x-show="status" x-text="status"></p>

            <div class="institution-actions institution-profile-actions">
                <x-btn variant="secondary" @click="$el.closest('dialog').close()" ::disabled="saving">Cerrar</x-btn>
                <x-btn type="submit" ::disabled="saving">
                    <x-app.icon name="check" :size="17" /> <span x-text="saving ? 'Guardando…' : 'Guardar cambios'">Guardar cambios</span>
                </x-btn>
            </div>
        </form>
        @unless (request()->routeIs('profile.edit'))
            <a href="{{ route('profile.edit') }}" class="institution-profile-account"><x-app.icon name="lock" /> Contraseña y cuenta</a>
        @endunless
    </div>
</dialog>
