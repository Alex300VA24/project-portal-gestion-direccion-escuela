<?php

use App\Modules\GestionPracticas\Support\Menu;

return [[
    'items' => array_map(static fn (array $item): array => [
        'route' => $item['ruta'],
        'label' => $item['texto'],
        'active' => $item['patron'],
        'icon' => $item['icono'],
    ], Menu::para(auth()->user())),
]];
