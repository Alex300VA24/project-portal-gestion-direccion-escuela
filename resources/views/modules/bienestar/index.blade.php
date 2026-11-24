<x-portal.module-gateway
    :module="$module"
    :schema="$schema"
    path="/bienestar"
    description="Atención y seguimiento del bienestar estudiantil con los datos institucionales del portal."
    :href="auth()->check() ? route('dashboard') : route('login')"
    :action="auth()->check() ? 'Volver al portal' : 'Iniciar sesión'"
>
    @isset($creating)
        <p class="quality-gateway-note">Formulario base de creación.</p>
    @endisset
</x-portal.module-gateway>
