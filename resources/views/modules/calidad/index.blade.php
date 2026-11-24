<x-portal.module-gateway
    :module="$module"
    :schema="$schema"
    path="/calidad"
    description="Gestión de procesos, indicadores, evidencias y planes de mejora con los datos del portal."
    :href="auth()->check() ? route('calidad.home') : route('login')"
    :action="auth()->check() ? 'Abrir módulo' : 'Iniciar sesión'"
/>
