<?php

if ($graduateArea) {
    return $esEgresado ? [
        ['items' => [
            ['route' => 'seguimiento-egresado.egresado.inicio', 'label' => 'Inicio', 'icon' => 'm3 10 9-7 9 7M5 9v12h5v-7h4v7h5V9'],
            ['route' => 'seguimiento-egresado.egresado.contacto', 'label' => 'Mi contacto', 'icon' => 'M4 4h16a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Zm-1 2 9 7 9-7', 'active' => 'seguimiento-egresado.egresado.contacto*'],
            ['route' => 'seguimiento-egresado.egresado.historial', 'label' => 'Mi historial', 'icon' => 'M9 5H5v16h14V5h-4M9 3h6v4H9ZM8 12l2 2 5-4M8 18h7', 'active' => 'seguimiento-egresado.egresado.historial*'],
        ]],
    ] : [];
}

return [
    ['items' => [
        ['route' => 'seguimiento-egresado.index', 'label' => 'Inicio', 'icon' => 'm3 10 9-7 9 7M5 9v12h5v-7h4v7h5V9', 'active' => ['seguimiento-egresado.index', 'seguimiento-egresado.index.*']],
        ['route' => 'seguimiento-egresado.padron', 'label' => 'Padrón y promociones', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0', 'active' => ['seguimiento-egresado.padron', 'seguimiento-egresado.padron.*']],
        ['route' => 'seguimiento-egresado.campanias', 'label' => 'Campañas e invitaciones', 'icon' => 'M4 4h16a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Zm-1 2 9 7 9-7', 'active' => ['seguimiento-egresado.campanias', 'seguimiento-egresado.campanias.*']],
        ['route' => 'seguimiento-egresado.empresas', 'label' => 'Encuesta empresarial', 'icon' => 'M4 21V3h12v18M16 9h4v12M2 21h20M8 7h4M8 11h4M8 15h4M9 21v-2h2v2', 'active' => ['seguimiento-egresado.empresas', 'seguimiento-egresado.empresas.*']],
        ['route' => 'seguimiento-egresado.indicadores', 'label' => 'Indicadores I1 a I6', 'icon' => 'M4 3v17h17M8 16v-4M13 16V8M18 16V5', 'active' => ['seguimiento-egresado.indicadores', 'seguimiento-egresado.indicadores.*']],
        ['route' => 'seguimiento-egresado.institucional', 'label' => 'Evaluación institucional', 'icon' => 'M9 5H5v16h14V5h-4M9 3h6v4H9ZM8 12l2 2 5-4M8 18h7', 'active' => ['seguimiento-egresado.institucional', 'seguimiento-egresado.institucional.*']],
    ]],
];
