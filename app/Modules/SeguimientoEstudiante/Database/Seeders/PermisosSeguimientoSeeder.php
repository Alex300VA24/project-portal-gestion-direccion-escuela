<?php

namespace App\Modules\SeguimientoEstudiante\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class PermisosSeguimientoSeeder extends Seeder
{
    /** @var array<string, list<string>> rol => permisos */
    private const PERMISOS = [
        'director_escuela' => [
            'seguimiento-estudiante.sat.gestionar',
            'seguimiento-estudiante.view', 'seguimiento-estudiante.tutoria.view', 'seguimiento-estudiante.tutoria.asignar',
            'seguimiento-estudiante.tutoria.causas.gestionar', 'seguimiento-estudiante.tutoria.programar',
            'seguimiento-estudiante.directorio.coordinacion', 'seguimiento-estudiante.plan-general.publicar', 'seguimiento-estudiante.plan-tutoria.revisar',
            'seguimiento-estudiante.nivelacion.documentos', 'seguimiento-estudiante.nivelacion.materiales.gestionar',
            'seguimiento-estudiante.nivelacion.criterios', 'seguimiento-estudiante.nivelacion.gestionar',
            'seguimiento-estudiante.nivelacion.recepcion',
            'seguimiento-estudiante.f7.editar', 'seguimiento-estudiante.f7.consolidar',
            'seguimiento-estudiante.indicadores.sincronizar', 'seguimiento-estudiante.piloto.ejecutar',
            'seguimiento-estudiante.alerta.view', 'seguimiento-estudiante.continuidad.view',
            'seguimiento-estudiante.consejeria.view',
        ],
        'secretaria' => [
            'seguimiento-estudiante.view', 'seguimiento-estudiante.secretaria.lotes', 'seguimiento-estudiante.secretaria.prevalidar',
            'seguimiento-estudiante.nivelacion.recepcion',
        ],
        'profesor' => [
            'seguimiento-estudiante.directorio.coordinacion',
            'seguimiento-estudiante.view', 'seguimiento-estudiante.tutoria.view', 'seguimiento-estudiante.tutoria.programar',
            'seguimiento-estudiante.nivelacion.agenda-docente', 'seguimiento-estudiante.plan-tutoria.editar', 'seguimiento-estudiante.nivelacion.documentos',
            'seguimiento-estudiante.nivelacion.materiales.gestionar', 'seguimiento-estudiante.nivelacion.gestionar',
            'seguimiento-estudiante.f7.editar', 'seguimiento-estudiante.f7.consolidar',
            'seguimiento-estudiante.alerta.view',
            'seguimiento-estudiante.consejeria.view',
        ],
        'alumno' => ['seguimiento-estudiante.view', 'seguimiento-estudiante.solicitud.create', 'seguimiento-estudiante.consejeria.view'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('seguimiento-estudiante.accesos.gestionar', 'web');
        foreach (self::PERMISOS as $rol => $permisos) {
            $role = Role::findOrCreate($rol, 'web');
            foreach ($permisos as $permiso) {
                Permission::findOrCreate($permiso, 'web');
            }
            $role->givePermissionTo($permisos);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
