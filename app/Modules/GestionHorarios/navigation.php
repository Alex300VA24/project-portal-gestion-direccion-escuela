<?php

use App\Modules\GestionHorarios\Services\AmbitoConsultaAdministrativa;

$user = auth()->user();

if (! $user) {
    return [
        ['items' => [
            ['route' => 'gestion-horarios.index', 'label' => 'Inicio', 'icon' => 'M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6'],
            ['route' => 'gestion-horarios.catalogo-publico', 'label' => 'Horarios publicados', 'icon' => 'M4 5h16v16H4zM8 3v4M16 3v4M4 10h16'],
        ]],
    ];
}

return [
    ['items' => [
        ['route' => 'gestion-horarios.index', 'label' => 'Inicio', 'icon' => 'M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6'],
        ['route' => 'gestion-horarios.consulta-publicados', 'label' => 'Horarios publicados', 'icon' => 'M4 5h16v16H4zM8 3v4M16 3v4M4 10h16', 'active' => ['gestion-horarios.consulta-publicados*', 'gestion-horarios.publicados', 'gestion-horarios.semana-publicada']],
        ['route' => 'gestion-horarios.panel', 'label' => 'Panel de ambientes', 'icon' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
    ]],
    ...($user->hasRole('profesor', 'web') ? [
        ['label' => 'Docencia', 'items' => [
            ['route' => 'gestion-horarios.mi-horario', 'label' => 'Mi horario', 'icon' => 'M5 5h14v16H5zM8 3v4M16 3v4M8 12h3M8 16h6'],
            ['route' => 'gestion-horarios.mi-disponibilidad', 'label' => 'Mi disponibilidad', 'icon' => 'M12 8v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0'],
        ]],
    ] : []),
    ...($user->can('gestion-horarios.view') && (new AmbitoConsultaAdministrativa)->escuelas($user) !== [] ? [
        ['label' => 'Administración', 'items' => [
            ['route' => 'gestion-horarios.administracion', 'label' => 'Espacio de trabajo', 'icon' => 'M4 4h16v16H4zM4 9h16M9 9v11'],
            ['route' => 'gestion-horarios.oferta', 'label' => 'Oferta académica', 'icon' => 'M4 19h16M6 16V8l6-4 6 4v8M9 12h6'],
            ['route' => 'gestion-horarios.secciones', 'label' => 'Secciones', 'icon' => 'M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01'],
            ['route' => 'gestion-horarios.asignacion-docente', 'label' => 'Asignación docente', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8M19 8v6M16 11h6'],
            ['route' => 'gestion-horarios.ambientes', 'label' => 'Ambientes', 'icon' => 'M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5'],
            ['route' => 'gestion-horarios.restricciones', 'label' => 'Restricciones', 'icon' => 'M12 3 3 20h18L12 3zM12 9v4M12 17h.01'],
            ['route' => 'gestion-horarios.preparacion', 'label' => 'Generación', 'icon' => 'M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1', 'active' => ['gestion-horarios.preparacion', 'gestion-horarios.borradores-qa', 'gestion-horarios.horarios']],
            ['route' => 'gestion-horarios.revisiones', 'label' => 'Revisión', 'icon' => 'm5 12 4 4L19 6', 'active' => ['gestion-horarios.revisiones', 'gestion-horarios.revision-trabajo-qa']],
        ]],
    ] : []),
];
