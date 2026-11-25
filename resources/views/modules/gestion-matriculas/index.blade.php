<x-portal.module-gateway
    :module="$module"
    :schema="$schema"
    path="/gestion-matriculas"
    description="Gestión institucional de matrículas no regulares dentro del portal integrado de la escuela."
    :href="auth()->check() ? route('gestion-matriculas.entrada') : route('login')"
    :action="auth()->check() ? 'Entrar a mi panel' : 'Iniciar sesión'"
    :secondary-href="auth()->check() ? route('dashboard') : null"
    :secondary-action="auth()->check() ? 'Volver al portal' : null"
>
    @isset($creating)
        <p class="quality-gateway-note">Formulario base de creación.</p>
    @endisset
</x-portal.module-gateway>
