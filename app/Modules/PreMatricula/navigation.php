<?php

$user = auth()->user();

if (! $user) {
    return [['items' => [
        ['route' => 'pre-matricula.index', 'label' => 'Inicio', 'icon' => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10'],
        ['route' => 'pre-matricula.registro', 'label' => 'Registro', 'icon' => 'M4 5h16v14H4zM8 9h8M8 13h5'],
    ]]];
}

$esAlumno = $user->hasRole('alumno');
$esCoordinacion = $user->hasAnyRole(['director_escuela', 'secretaria']);

return [
    ['items' => [
        ...($esAlumno ? [['route' => 'pre-matricula.alumno.index', 'label' => 'Mi prematrícula', 'icon' => 'M4 5h16v14H4zM8 9h8M8 13h5', 'active' => ['pre-matricula.alumno.index', 'pre-matricula.alumno.index.*']]] : []),
        ...($esAlumno ? [['route' => 'pre-matricula.alumno.historial', 'label' => 'Mis constancias', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5M9 13h6M9 17h6', 'active' => ['pre-matricula.alumno.historial', 'pre-matricula.alumno.historial.*']]] : []),
        ...($esAlumno ? [['route' => 'pre-matricula.alumno.historial-academico', 'label' => 'Historial académico', 'icon' => 'M3 3v18h18m7 15 4-4 3 3 5-6', 'active' => ['pre-matricula.alumno.historial-academico', 'pre-matricula.alumno.historial-academico.*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.index', 'label' => 'Inicio', 'icon' => 'm3 11 9-8 9 8M5 10v10h5v-6h4v6h5V10', 'active' => ['pre-matricula.coordinacion.index', 'pre-matricula.coordinacion.index.*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.periodos', 'label' => 'Períodos', 'icon' => 'M8 2v4M16 2v4M3 4h18v18h-18zM3 10h18M8 14h3', 'active' => ['pre-matricula.coordinacion.periodos*', 'pre-matricula.coordinacion.periodo*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.plan', 'label' => 'Cursos y malla curricular', 'icon' => 'M4 19.5V5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2zM8 7h8M8 11h6', 'active' => ['pre-matricula.coordinacion.plan*', 'pre-matricula.coordinacion.curso*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.ventanas', 'label' => 'Ventanas', 'icon' => 'M3 5h18v16h-18zM3 10h18M8 3v4M16 3v4', 'active' => ['pre-matricula.coordinacion.ventanas', 'pre-matricula.coordinacion.ventanas.*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.historial', 'label' => 'Historial académico', 'icon' => 'M3 3v18h18m7 15 4-4 3 3 5-6', 'active' => ['pre-matricula.coordinacion.historial', 'pre-matricula.coordinacion.historial.*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.registros', 'label' => 'Registros', 'icon' => 'M6 2h8l4 4v16H6zM14 2v5h5', 'active' => ['pre-matricula.coordinacion.registros', 'pre-matricula.coordinacion.registros.*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.demanda', 'label' => 'Demanda', 'icon' => 'M4 19V9m5 10V5m5 14v-8m5 8V7', 'active' => ['pre-matricula.coordinacion.demanda*', 'pre-matricula.coordinacion.interesados']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.cuentas', 'label' => 'Cuentas', 'icon' => 'M5 8a4 4 0 1 0 8 0 4 4 0 1 0 -8 0M2 21a7 7 0 0 1 14 0M17 11h6M20 8v6', 'active' => ['pre-matricula.coordinacion.cuentas', 'pre-matricula.coordinacion.cuentas.*']]] : []),
        ...($esCoordinacion ? [['route' => 'pre-matricula.coordinacion.estudiantes', 'label' => 'Estudiantes', 'icon' => 'M8 8a4 4 0 1 0 8 0 4 4 0 1 0 -8 0M4 21a8 8 0 0 1 16 0', 'active' => ['pre-matricula.coordinacion.estudiante*']]] : []),
    ]],
];
