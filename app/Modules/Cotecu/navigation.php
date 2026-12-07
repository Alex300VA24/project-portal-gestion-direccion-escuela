<?php

$user = auth()->user();

return [
    ['items' => [
        ...($user->can('cotecu.view') ? [['route' => 'cotecu.index', 'label' => 'Inicio', 'icon' => 'm3 11 9-8 9 8M5 10v10h5v-6h4v6h5V10']] : []),
        ...($user->can('cotecu.silabo.upload') ? [['route' => 'cotecu.mis-silabos', 'label' => 'Mis sílabos', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5M12 19v-7m9 15 3-3 3 3']] : []),
        ...($user->can('cotecu.silabo.list') ? [['route' => 'cotecu.silabos.index', 'label' => 'Sílabos', 'icon' => 'M5 4h14v17h-14zM9 4.5V3h6v1.5M9 10h6M9 14h6M9 18h4']] : []),
        ...($user->can('cotecu.silabo.review') ? [['route' => 'cotecu.silabos.revisiones', 'label' => 'Revisar sílabos', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5m9 14.5 2 2 4-4']] : []),
        ...($user->can('cotecu.plan.upload') ? [['route' => 'cotecu.mis-planes', 'label' => 'Mis planes', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5M12 19v-7m9 15 3-3 3 3']] : []),
        ...($user->can('cotecu.plan.list') ? [['route' => 'cotecu.planes.index', 'label' => 'Planes curriculares', 'icon' => 'M6 3h9l4 4v14H6zM15 3v4h4M9 12h7M9 16h7']] : []),
        ...($user->can('cotecu.plan.review') ? [['route' => 'cotecu.planes.revisiones', 'label' => 'Revisar planes', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5m9 14.5 2 2 4-4', 'active' => 'cotecu.planes.revisiones*']] : []),
        ...($user->can('cotecu.view') ? [['route' => 'cotecu.documentos-oficiales', 'label' => 'Documentos oficiales', 'icon' => 'M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM3 11h18']] : []),
    ]],
];
