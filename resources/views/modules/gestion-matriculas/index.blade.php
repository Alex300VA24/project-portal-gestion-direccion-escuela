<x-portal.module-gateway
    :module="$module"
    :schema="$schema"
    path="/gestion-matriculas"
    description="Gestión institucional de matrículas no regulares dentro del portal integrado de la escuela."
    :href="auth()->check() ? route('dashboard') : route('login')"
    :action="auth()->check() ? 'Volver al portal' : 'Iniciar sesión'"
>
    @isset($creating)
        <p class="quality-gateway-note">Formulario base de creación.</p>
    @endisset
</x-portal.module-gateway>
