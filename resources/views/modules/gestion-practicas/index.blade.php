<x-portal.module-gateway
    :module="$module"
    :schema="$schema"
    path="/gestion-practicas"
    description="Convocatorias, postulaciones, seguimiento y evaluación de las prácticas preprofesionales."
    :href="auth()->check() ? route('gestion-practicas.panel') : route('login')"
    :action="auth()->check() ? 'Abrir módulo' : 'Iniciar sesión'"
/>
