@php
    $isStudentTracking = $module === 'seguimiento-estudiante';
    $code = $isStudentTracking ? 'SES' : 'HOR';
    $navigation = $isStudentTracking
        ? require app_path('Modules/SeguimientoEstudiante/navigation.php')
        : require app_path('Modules/GestionHorarios/navigation.php');
@endphp

<x-app.module :code="$code" :navigation="$navigation"
    :class="$isStudentTracking ? 'portal-module-body student-tracking-module' : 'portal-module-body horarios-module'">
    <div class="module-content">
        {{ $slot }}
    </div>
</x-app.module>
