<?php

$usuario = auth()->user();
$esCoordinacion = $usuario->hasAnyRole(['director_escuela', 'secretaria']);
$esDirector = $usuario->hasRole('director_escuela');
$esProfesor = $usuario->hasRole('profesor');
$esAlumno = $usuario->hasRole('alumno');

return [
    ['items' => [
        ...($esCoordinacion ? [['route' => 'gestion-matriculas.coordinacion.index', 'label' => 'Inicio', 'icon' => 'm3 11 9-8 9 8M5 10v10h5v-6h4v6h5V10', 'active' => ['gestion-matriculas.coordinacion.index', 'gestion-matriculas.coordinacion.index.*']]] : []),
        ...($esCoordinacion ? [['route' => 'gestion-matriculas.coordinacion.casos', 'label' => 'Alumnos no regulares', 'icon' => 'M5 8a4 4 0 1 0 8 0 4 4 0 1 0 -8 0M2 21a7 7 0 0 1 14 0M17 11h6M20 8v6', 'active' => ['gestion-matriculas.coordinacion.casos*', 'gestion-matriculas.coordinacion.caso*']]] : []),
        ...($esCoordinacion ? [['route' => 'gestion-matriculas.coordinacion.bitacora', 'label' => 'Bitácora', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5M9 13h6M9 17h6', 'active' => ['gestion-matriculas.coordinacion.bitacora', 'gestion-matriculas.coordinacion.bitacora.*']]] : []),
        ...($esCoordinacion ? [['route' => 'gestion-matriculas.coordinacion.reportes', 'label' => 'Reportes', 'icon' => 'M4 19V9m5 10V5m5 14v-8m5 8V7', 'active' => ['gestion-matriculas.coordinacion.reportes', 'gestion-matriculas.coordinacion.reportes.*']]] : []),
        ...($esDirector ? [['route' => 'gestion-matriculas.coordinacion.notas', 'label' => 'Notas de estudiantes', 'icon' => 'M3 3v18h18m7 15 4-4 3 3 5-6', 'active' => ['gestion-matriculas.coordinacion.notas', 'gestion-matriculas.coordinacion.notas.*']]] : []),
        ...($esProfesor ? [['route' => 'gestion-matriculas.profesor.secciones', 'label' => 'Mis secciones', 'icon' => 'M4 19.5V5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2zM8 7h8M8 11h6', 'active' => ['gestion-matriculas.profesor.secci*', 'gestion-matriculas.profesor.curso*']]] : []),
        ...($esAlumno ? [['route' => 'gestion-matriculas.alumno.notas', 'label' => 'Mis notas', 'icon' => 'M4 5h16v14H4zM8 9h8M8 13h5', 'active' => ['gestion-matriculas.alumno.notas', 'gestion-matriculas.alumno.notas.*']]] : []),
    ]],
];
