<?php

use App\Modules\SeguimientoEstudiante\Policies\ExpedientePolicy;
use App\Modules\SeguimientoEstudiante\Services\Secretaria\LotesSecretaria;
use App\Modules\SeguimientoEstudiante\Services\SeguimientoEstudianteService;
use App\Modules\SeguimientoEstudiante\Services\Tutoria\AsignacionTutoriaService;

$user = auth()->user();
$persona = app(SeguimientoEstudianteService::class)->personaActual($user);
$coordina = $persona !== null && $user->canAny(['seguimiento-estudiante.tutoria.asignar', 'seguimiento-estudiante.plan-general.publicar', 'seguimiento-estudiante.plan-tutoria.revisar'])
    && app(AsignacionTutoriaService::class)->ambitos($persona)->exists();
$atiende = $persona !== null && $user->can('seguimiento-estudiante.tutoria.view')
    && app(ExpedientePolicy::class)->asignacionesVigentes($persona)->exists();
$recibe = $persona !== null && $user->can('seguimiento-estudiante.secretaria.lotes')
    && app(LotesSecretaria::class)->ambitos($persona)->exists();

return [
    ['items' => [
        ...($user->can('seguimiento-estudiante.accesos.gestionar') ? [['route' => 'seguimiento-estudiante.accesos.index', 'label' => 'Accesos', 'icon' => 'M5 8h14v12H5zM8 8V5a4 4 0 0 1 8 0v3']] : []),
        ['route' => 'seguimiento-estudiante.index', 'label' => 'Inicio y expedientes', 'icon' => 'M3 11.5 12 4l9 7.5M5 10v10h14V10M9 20v-6h6v6', 'active' => ['seguimiento-estudiante.index', 'seguimiento-estudiante.expediente']],
        ['route' => 'seguimiento-estudiante.avisos.index', 'label' => 'Avisos de tutoría', 'icon' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4', 'active' => 'seguimiento-estudiante.avisos.*'],
        ...($user->can('seguimiento-estudiante.consejeria.view') ? [['route' => 'seguimiento-estudiante.consejeria.index', 'label' => 'Consejería', 'icon' => 'M8 10h8M8 14h5M5 4h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-4 3V6a2 2 0 0 1 2-2z', 'active' => 'seguimiento-estudiante.consejeria.*']] : []),
        ['route' => 'seguimiento-estudiante.nivelacion.ingreso', 'label' => 'Ingreso y nivelación', 'icon' => 'M4 19.5V5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2.5M8 7h6M8 11h6'],
        ...($user->can('seguimiento-estudiante.nivelacion.agenda-docente') ? [['route' => 'seguimiento-estudiante.nivelacion.agenda-docente', 'label' => 'Sesiones de nivelación', 'icon' => 'M4 5h16v16H4zM8 3v4M16 3v4M4 10h16M8 14h3M8 18h5']] : []),
        ...($coordina && $user->can('seguimiento-estudiante.tutoria.asignar') ? [['route' => 'seguimiento-estudiante.asignaciones.index', 'label' => 'Asignaciones', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8M19 8v6M16 11h6', 'active' => 'seguimiento-estudiante.asignaciones.*']] : []),
        ...($atiende && $user->can('seguimiento-estudiante.plan-tutoria.editar') ? [['route' => 'seguimiento-estudiante.planes.index', 'label' => 'Planes de tutoría', 'icon' => 'M4 5h16v14H4zM8 9h8M8 13h6', 'active' => ['seguimiento-estudiante.planes.index', 'seguimiento-estudiante.planes.mostrar']]] : []),
        ...($coordina && $user->can('seguimiento-estudiante.plan-tutoria.revisar') ? [['route' => 'seguimiento-estudiante.planes.coordinacion', 'label' => 'Revisar aportes', 'icon' => 'm5 12 4 4L19 6M5 6h5M5 18h5', 'active' => ['seguimiento-estudiante.planes.coordinacion', 'seguimiento-estudiante.planes.presentados']]] : []),
        ...((($coordina && $user->can('seguimiento-estudiante.plan-general.publicar')) || $atiende) ? [['route' => 'seguimiento-estudiante.plan-general.index', 'label' => 'Plan general', 'icon' => 'M6 3h9l3 3v15H6zM14 3v4h4M9 12h6M9 16h6', 'active' => 'seguimiento-estudiante.plan-general.*']] : []),
        ...($recibe ? [['route' => 'seguimiento-estudiante.secretaria.lotes.index', 'label' => 'Lotes de Secretaría', 'icon' => 'M4 7h16M6 3h12l2 4v14H4V7zM9 11h6', 'active' => 'seguimiento-estudiante.secretaria.lotes.*']] : []),
        ...($user->can('seguimiento-estudiante.secretaria.prevalidar') ? [['route' => 'seguimiento-estudiante.secretaria.recepcion', 'label' => 'Recepción CSV', 'icon' => 'M12 3v12M7 10l5 5 5-5M5 21h14']] : []),
        ...($user->can('seguimiento-estudiante.nivelacion.documentos') ? [['route' => 'seguimiento-estudiante.nivelacion.documentos', 'label' => 'Documentos', 'icon' => 'M6 3h9l3 3v15H6zM14 3v4h4']] : []),
        ...((($coordina && $user->can('seguimiento-estudiante.nivelacion.gestionar')) || ($recibe && $user->can('seguimiento-estudiante.nivelacion.recepcion'))) ? [['route' => 'seguimiento-estudiante.nivelacion.gestion.index', 'label' => 'Gestión F1–F3', 'icon' => 'M4 6h16M4 12h16M4 18h10', 'active' => 'seguimiento-estudiante.nivelacion.gestion.*']] : []),
        ...($user->can('seguimiento-estudiante.f7.editar') ? [['route' => 'seguimiento-estudiante.informes.index', 'label' => 'Informes F7 y Calidad', 'icon' => 'M4 4h16v16H4zM8 9h8M8 13h5', 'active' => 'seguimiento-estudiante.informes.*']] : []),
    ]],
];
