<?php

$user = auth()->user();

if (! $user) {
    return [
        ['items' => [
            ['route' => 'gestion-horarios.index', 'label' => 'Inicio', 'icon' => 'M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6'],
            ['route' => 'gestion-horarios.catalogo-publico', 'label' => 'Horarios publicados', 'icon' => 'M4 5h16v16H4zM8 3v4M16 3v4M4 10h16M8 15l2 2 5-5'],
        ]],
    ];
}

return [
    ['items' => [
        ['route' => 'gestion-horarios.index', 'label' => 'Inicio', 'icon' => 'M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6'],
        ...($user->hasRole('profesor', 'web') ? [
            ['route' => 'gestion-horarios.mi-disponibilidad', 'label' => 'Mi disponibilidad', 'icon' => 'M12 8v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0'],
            ['route' => 'gestion-horarios.mi-horario', 'label' => 'Mi horario', 'icon' => 'M5 5h14v16H5zM8 3v4M16 3v4M8 12h3M8 16h6'],
        ] : []),
        ['route' => 'gestion-horarios.consulta-publicados', 'label' => 'Horarios publicados', 'icon' => 'M4 5h16v16H4zM8 3v4M16 3v4M4 10h16M8 15l2 2 5-5', 'active' => ['gestion-horarios.consulta-publicados*', 'gestion-horarios.publicados', 'gestion-horarios.semana-publicada']],
        ['route' => 'gestion-horarios.panel', 'label' => 'Panel de ambientes', 'icon' => 'M3 4h18v13H3zM12 17v4M8 21h8M7 8h4M7 12h4M15 8h2M15 12h2'],
    ]],
    ...($user->hasAnyRole(['director_escuela', 'secretaria']) ? [
        ['label' => 'Administración', 'items' => [
            ['route' => 'gestion-horarios.recursos', 'label' => 'Recursos académicos', 'icon' => 'M12 7C9 4 5 4 2 5v15c4-1 7-1 10 2 3-3 6-3 10-2V5c-3-1-7-1-10 2zM12 7v15M5 9h4M15 9h4M5 13h4M15 13h4', 'active' => ['gestion-horarios.recursos','gestion-horarios.docentes','gestion-horarios.prioridad-docente','gestion-horarios.catalogo-ambientes']],
            ['route' => 'gestion-horarios.administracion', 'label' => 'Planificación académica', 'icon' => 'M4 5h16v15H4zM8 3v4M16 3v4M4 10h16M9 10v10M15 10v10M4 15h16', 'active' => ['gestion-horarios.administracion', 'gestion-horarios.oferta', 'gestion-horarios.secciones', 'gestion-horarios.asignacion-docente', 'gestion-horarios.disponibilidad-docente', 'gestion-horarios.restricciones', 'gestion-horarios.horarios', 'gestion-horarios.preparacion', 'gestion-horarios.borradores-qa']],
            ['route' => 'gestion-horarios.periodos', 'label' => 'Periodos académicos', 'icon' => 'M4 5h16v16H4zM8 3v4M16 3v4M4 10h16M8 14h8M8 17h5'],
            ['route' => 'gestion-horarios.revisiones', 'label' => 'Revisión', 'icon' => 'M9 4H6a2 2 0 0 0-2 2v14a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V6a2 2 0 0 0-2-2h-3M9 3h6v4H9zM8 14l3 3 5-6', 'active' => ['gestion-horarios.revisiones', 'gestion-horarios.revision-trabajo-qa']],
        ]],
    ] : []),
];
