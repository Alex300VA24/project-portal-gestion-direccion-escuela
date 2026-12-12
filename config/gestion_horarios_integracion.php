<?php

return [
    'escuela_codigo' => env('HORARIOS_ESCUELA_CODIGO', ''),
    'python' => env('HORARIOS_PYTHON', 'python'),
    // Sincronización histórica por periodo completo y contrato de cierre.
    // El registro manual y la importación por sede no dependen de esta opción.
    'habilitada' => env('HORARIOS_INTEGRACION_HABILITADA', false),
    // EN_CURSO + ventanas finalizadas no equivale por sí solo a un cierre oficial.
    // Usar esta transición únicamente si Prematrícula la acredita como tal.
    'cierre_por_transicion' => env('HORARIOS_INTEGRACION_CIERRE_POR_TRANSICION', false),
    // 0 deshabilita la sincronización programada; el comando exige habilitación.
    'periodo' => (int) env('HORARIOS_INTEGRACION_PERIODO', 0),
];
