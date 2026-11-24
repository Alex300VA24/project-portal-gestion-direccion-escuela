<x-portal.module-gateway
    :module="$module"
    :schema="$schema"
    path="/pre-matricula"
    description="Intención de matrícula, validación de prerrequisitos, constancias y estimación de demanda por curso."
    :href="auth()->check() ? route('dashboard') : route('login')"
    :action="auth()->check() ? 'Volver al portal' : 'Iniciar sesión'"
/>
