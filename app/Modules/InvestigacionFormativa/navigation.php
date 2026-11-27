<?php

$user = auth()->user();

return [
    ['items' => [
        ['route' => 'investigacion-formativa.index', 'label' => 'Inicio', 'icon' => 'm3 11 9-8 9 8M5 10v10h5v-6h4v6h5V10'],
    ]],
    ...($user->hasRole('director_escuela') ? [
        ['items' => [
            ['route' => 'investigacion-formativa.director.index', 'label' => 'Dirección', 'icon' => 'M4 19V9m5 10V5m5 14v-8m5 8V7m4 8 5-3 5 5 5-4', 'active' => ['investigacion-formativa.director.index', 'investigacion-formativa.director.resultados']],
            ['route' => 'investigacion-formativa.director.cursos.index', 'label' => 'Cursos y habilitación', 'icon' => 'M4 6h16M4 12h16M4 18h7', 'active' => ['investigacion-formativa.director.cursos.*', 'investigacion-formativa.director.encuestas.*', 'investigacion-formativa.director.secciones.habilitacion']],
        ]],
    ] : []),
    ...($user->hasRole('secretaria') ? [
        ['items' => [
            ['route' => 'investigacion-formativa.secretaria.index', 'label' => 'Secretaría', 'icon' => 'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 3h6v4h-6zM8 12h8M8 16h5', 'active' => 'investigacion-formativa.secretaria.*'],
        ]],
    ] : []),
    ...($user->hasRole('profesor') ? [
        ['items' => [
            ['route' => 'investigacion-formativa.docente.cursos.index', 'label' => 'Docencia', 'icon' => 'M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M6 7a4 4 0 1 0 8 0 4 4 0 1 0 -8 0M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
            ['route' => 'investigacion-formativa.docente.grupos.index', 'label' => 'Grupos y avances', 'icon' => 'M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M6 7a4 4 0 1 0 8 0 4 4 0 1 0 -8 0M16.6 8a2.4 2.4 0 1 0 4.8 0 2.4 2.4 0 1 0 -4.8 0', 'active' => ['investigacion-formativa.docente.grupos.*', 'investigacion-formativa.docente.titulos.*', 'investigacion-formativa.docente.evaluaciones.*'], 'params' => [request()->route('seccion') ?? request()->integer('seccion')]],
        ]],
    ] : []),
    ...($user->hasRole('alumno') ? [
        ['items' => [
            ['route' => 'investigacion-formativa.alumno.cursos.index', 'label' => 'Estudiante', 'icon' => 'm22 10-10-5-10 5 10 5 10-5zM6 12v5c0 1 2 2.5 6 2.5s6-1.5 6-2.5v-5M22 10v6'],
        ]],
    ] : []),
];
