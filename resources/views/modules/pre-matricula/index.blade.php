<x-portal.module-gateway
    :module="$module"
    :schema="$schema"
    path="/pre-matricula"
    description="Intención de matrícula, validación de prerrequisitos, constancias y estimación de demanda por curso."
    :href="auth()->check() ? route('dashboard') : route('pre-matricula.registro')"
    :action="auth()->check() ? 'Volver al portal' : 'Registrarme como estudiante'"
    :secondary-href="auth()->check() ? null : route('login')"
    :secondary-action="auth()->check() ? null : 'Iniciar sesión'"
/>
