<?php

$icons = [
    'inicio' => 'M3 10.5 12 3l9 7.5M5 9.5V21h14V9.5M10 21v-6h4v6',
    'proyecto' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5M9 13h6M9 17h6',
    'avances' => 'M12 15V4m7 9 5-5 5 5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4',
    'observaciones' => 'M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12zM8.5 10.5h7M8.5 14h4',
    'proyectos' => 'M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
    'sustentaciones' => 'M3 5h18v16h-18zM16 3v4M8 3v4M3 10h18m9 15 2 2 4-4',
    'panel' => 'M3 3h7v9h-7zM14 3h7v5h-7zM14 12h7v9h-7zM3 16h7v5h-7z',
    'resoluciones' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5m9 15 2 2 4-4',
    'rubrica' => 'M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zM8 8l1.5 1.5L12 7M14 8.5h3M8 14l1.5 1.5L12 13M14 14.5h3',
    'actas' => 'M5 4h14v17h-14zM9 4V3h6v1M9 10h6M9 14h6M9 18h3',
];

$current = $tesisNav['activo'] ?? null;

return [[
    'items' => array_map(static function (array $item) use ($icons, $current): array {
        $pending = $item['insignia'];

        return [
            'href' => $item['url'],
            'label' => $item['etiqueta'],
            'icon' => $icons[$item['clave']] ?? 'M12 4a8 8 0 1 0 0 16 8 8 0 1 0 0-16M12 8v4l2.5 2.5',
            'current' => $current === $item['clave'],
            'badge' => $pending,
            'accessibleLabel' => $item['etiqueta'].match (true) {
                $pending === 1 => ', 1 pendiente',
                $pending > 1 => ', '.$pending.' pendientes',
                default => '',
            },
        ];
    }, $tesisNav['menu'] ?? []),
]];
