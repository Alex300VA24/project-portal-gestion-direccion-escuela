<?php

return [
    ['items' => [
        ['route' => 'calidad.home', 'label' => 'Inicio', 'icon' => 'M3 11 12 3l9 8M5 10v10h5v-6h4v6h5V10'],
        ['route' => 'calidad.process-map', 'active' => 'calidad.process-map*', 'label' => 'Mapa de procesos',
            'icon' => 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3zM10 6.5h4M17.5 10v4M10 17.5h4M6.5 10v4'],
        ['route' => 'calidad.indicators', 'active' => ['calidad.indicators*', 'calidad.measurements*'], 'label' => 'Indicadores',
            'icon' => 'M4 19V9m5 10V5m5 14v-8m5 8V7'],
    ]],
    ['label' => 'Acreditación', 'items' => [
        ['route' => 'calidad.requirements', 'active' => 'calidad.requirements*', 'label' => 'Requisitos',
            'icon' => 'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h9'],
        ['route' => 'calidad.evidences', 'active' => 'calidad.evidences*', 'label' => 'Evidencias',
            'icon' => 'M21 11.5 12.5 20a5 5 0 0 1-7-7L14 4.5a3.5 3.5 0 0 1 5 5L10.5 18a2 2 0 0 1-3-3L15 7.5'],
        ['route' => 'calidad.gaps', 'label' => 'Brechas', 'icon' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18ZM12 8v5m0 3.5h.01'],
        ['route' => 'calidad.improvements', 'label' => 'Mejora continua',
            'icon' => 'M3 12a9 9 0 0 1 15.5-6.2L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.2L3 16M3 21v-5h5'],
    ]],
    ['label' => 'Repositorio', 'items' => [
        ['route' => 'calidad.documents', 'label' => 'Documentos', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5M9 12h6M9 16h6'],
    ]],
];
