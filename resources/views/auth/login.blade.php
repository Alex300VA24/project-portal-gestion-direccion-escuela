<x-guest-layout :institutional="true">
    <div class="login-heading">
        <h1 id="login-title">Bienvenido de nuevo.</h1>
        <p>Ingresa con tu correo institucional para continuar.</p>
    </div>

    <x-auth-session-status class="login-status" role="status" :status="session('status')" />

    @if ($errors->any())
        <div class="login-error-summary" role="alert" tabindex="-1" x-data x-init="$nextTick(() => $el.focus())">
            <x-portal.module-icon d="M12 3 2 21h20L12 3zm0 7v4m0 3v.5" />
            <div>
                <strong>No pudimos iniciar tu sesión.</strong>
                <p>Revisa los datos e inténtalo otra vez.</p>
            </div>
        </div>
    @endif

    <form class="login-form" method="POST" action="{{ route('login') }}" aria-labelledby="login-title"
        x-data="{ showPassword: false, submitting: false }" x-on:submit="submitting = true">
        @csrf

        <div class="login-field">
            <label for="email">Correo institucional</label>
            <div class="login-input">
                <x-portal.module-icon d="M4 6h16v12H4zM4 7l8 6 8-6" />
                <input id="email" type="email" name="email" value="{{ old('email') }}" required
                    @if (!$errors->any()) autofocus @endif
                    autocomplete="username" inputmode="email" placeholder="nombre@unitru.edu.pe"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            </div>
            @error('email')<p id="email-error" class="login-field-error">{{ $message }}</p>@enderror
        </div>

        <div class="login-field">
            <div class="login-label-row">
                <label for="password">Contraseña</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                @endif
            </div>
            <div class="login-input">
                <x-portal.module-icon d="M5 10h14v10H5zM8 10V7a4 4 0 0 1 8 0v3" />
                <input id="password" type="password" x-bind:type="showPassword ? 'text' : 'password'" name="password"
                    required autocomplete="current-password" placeholder="Ingresa tu contraseña"
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button class="login-password-toggle" type="button" x-cloak x-on:click="showPassword = !showPassword"
                    aria-label="Mostrar contraseña" x-bind:aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    aria-controls="password">
                    <svg class="module-icon" x-show="!showPassword" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/>
                    </svg>
                    <svg class="module-icon" x-show="showPassword" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m3 3 18 18M10.6 6.1A10.5 10.5 0 0 1 12 6c6.5 0 10 6 10 6a17 17 0 0 1-2.1 2.8M6.2 6.2C3.5 8 2 12 2 12s3.5 6 10 6c1.3 0 2.5-.2 3.5-.6"/>
                    </svg>
                </button>
            </div>
            @error('password')<p id="password-error" class="login-field-error">{{ $message }}</p>@enderror
        </div>

        <label class="login-remember" for="remember_me">
            <input id="remember_me" type="checkbox" name="remember" value="1">
            <span>Mantener mi sesión iniciada</span>
        </label>

        <x-btn class="login-submit" type="submit" x-bind:disabled="submitting">
            <span x-show="!submitting">Ingresar al portal</span>
            <x-portal.module-icon d="M5 12h14m-6-6 6 6-6 6" x-show="!submitting" />
            <span x-cloak x-show="submitting" class="login-submit-loading"><i aria-hidden="true"></i>Verificando tu cuenta…</span>
        </x-btn>
        <span class="sr-only" role="status" x-text="submitting ? 'Verificando tu cuenta…' : ''"></span>
    </form>

    @php($support = config('portal.contact.support'))
    <p class="login-help">
        ¿Necesitas ayuda?
        @if (filter_var($support, FILTER_VALIDATE_EMAIL))
            Escribe a <a href="mailto:{{ $support }}">{{ $support }}</a>.
        @else
            <a href="{{ route('landing') }}#contacto">Consulta el contacto de la escuela</a>.
        @endif
    </p>
</x-guest-layout>
