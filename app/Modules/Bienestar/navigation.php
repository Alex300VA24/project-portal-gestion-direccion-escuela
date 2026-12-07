<?php

$user = auth()->user();

return [
    ['items' => [
        ['route' => 'bienestar.index', 'label' => 'Inicio', 'icon' => 'm3 11 9-8 9 8M5 10v10h5v-6h4v6h5V10'],
    ]],
    ...($user && ($user->hasRole('alumno') || $user->can('bienestar.solicitar')) ? [
        ['label' => 'Estudiante', 'items' => [
            ['route' => 'bienestar.alumno.solicitudes.index', 'label' => 'Mis Solicitudes', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'active' => 'bienestar.alumno.solicitudes.*'],
            ['route' => 'bienestar.alumno.citas.index', 'label' => 'Mis Citas', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => 'bienestar.alumno.citas.*'],
        ]],
    ] : []),
    ...($user && ($user->hasRole('profesor') || $user->can('bienestar.reportar')) ? [
        ['label' => 'Docencia', 'items' => [
            ['route' => 'bienestar.profesor.index', 'label' => 'Mis Reportes', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
            ['route' => 'bienestar.profesor.create', 'label' => 'Reportar Riesgo', 'icon' => 'M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z'],
        ]],
    ] : []),
    ...($user && ($user->hasRole('secretaria') || $user->can('bienestar.secretaria')) ? [
        ['label' => 'Secretaría', 'items' => [
            ['route' => 'bienestar.secretaria.alertas', 'label' => 'Alertas en Revisión', 'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z', 'active' => 'bienestar.secretaria.alertas*'],
            ['route' => 'bienestar.secretaria.solicitudes', 'label' => 'Recepción Solicitudes', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'active' => 'bienestar.secretaria.solicitudes*'],
            ['route' => 'bienestar.secretaria.indicadores', 'label' => 'Indicadores Operativos', 'icon' => 'M3 3v18h18M7 16l4-4 4 4 5-6'],
        ]],
    ] : []),
    ...($user && ($user->hasRole('bienestar') || $user->can('bienestar.gestionar')) ? [
        ['label' => 'Equipo de Bienestar', 'items' => [
            ['route' => 'bienestar.panel.index', 'label' => 'Panel de Alertas', 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'active' => ['bienestar.panel.index', 'bienestar.panel.atender', 'bienestar.panel.alertas.*']],
            ['route' => 'bienestar.panel.casos.index', 'label' => 'Casos y Citas', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'active' => ['bienestar.panel.casos.*', 'bienestar.panel.derivar']],
            ['route' => 'bienestar.catalogo-solicitudes.index', 'label' => 'Catálogo Trámites UNT', 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10', 'active' => 'bienestar.catalogo-solicitudes.*'],
            ['route' => 'bienestar.panel.solicitudes.index', 'label' => 'Dictaminar Solicitudes', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', 'active' => 'bienestar.panel.solicitudes.*'],
        ]],
    ] : []),
    ...($user && ($user->hasRole('director_escuela') || $user->hasRole('bienestar') || $user->can('bienestar.estadisticas')) ? [
        ['label' => 'Estadísticas', 'items' => [
            ['route' => 'bienestar.director.index', 'label' => 'Estadísticas y Reportes', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'active' => 'bienestar.director.*'],
        ]],
    ] : []),
    ['items' => [
        ['route' => 'bienestar.informacion.index', 'label' => 'Normativa Académica', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253', 'active' => 'bienestar.informacion.*'],
    ]],
];
