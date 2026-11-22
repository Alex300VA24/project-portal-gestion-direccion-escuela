<?php

namespace App\Modules\Calidad\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permisos de escritura del módulo Calidad. La lectura sigue abierta a toda cuenta verificada
 * (comportamiento previo); los permisos controlan quién registra, vincula, valida y evalúa.
 */
final class CalidadPermissionSeeder extends Seeder
{
    /** @var array<string, string> permiso => descripción para auditoría y documentación */
    public const PERMISOS = [
        'calidad.registrar-mediciones' => 'Registrar mediciones de indicadores',
        'calidad.cargar-evidencias' => 'Cargar evidencias y vincularlas a requisitos',
        'calidad.validar-evidencias' => 'Validar o rechazar evidencias cargadas',
        'calidad.proponer-vinculos' => 'Proponer vínculos indicador–requisito',
        'calidad.aprobar-vinculos' => 'Aprobar o rechazar vínculos indicador–requisito y evidencia–requisito',
        'calidad.evaluar-requisitos' => 'Evaluar el cumplimiento de requisitos (juicio humano)',
    ];

    /** @var array<string, list<string>> */
    private const ROLES = [
        'director_escuela' => ['*'],
        'comite_calidad' => ['*'],
        'secretaria' => ['calidad.registrar-mediciones', 'calidad.cargar-evidencias', 'calidad.proponer-vinculos'],
        'profesor' => ['calidad.cargar-evidencias', 'calidad.proponer-vinculos'],
        'alumno' => [],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISOS) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::ROLES as $roleName => $permisos) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->givePermissionTo($permisos === ['*'] ? array_keys(self::PERMISOS) : $permisos);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
