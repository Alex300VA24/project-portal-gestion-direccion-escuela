<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crea los permisos de COTECU y los asigna a los roles institucionales.
 *
 * Idempotente: se puede ejecutar cuantas veces sea necesario.
 * Uso: php artisan db:seed --class=CotecuPermissionsSeeder
 *
 * Los roles son compartidos con los demás módulos, por eso se usa
 * givePermissionTo (suma) y jamás syncPermissions (borraría permisos ajenos).
 */
class CotecuPermissionsSeeder extends Seeder
{
    /**
     * Permisos del módulo. Los nombres son contrato con rutas, policies y
     * vistas: no se renombran una vez entregados; un permiso nuevo es una
     * línea nueva aquí.
     */
    private const PERMISSIONS = [
        'cotecu.view',
        'cotecu.silabo.upload',
        'cotecu.silabo.list',
        'cotecu.plan.list',
        'cotecu.plan.upload',
        // Un permiso por documento oficial (1 a 1 con la fila de
        // cotecu.documentos_oficiales). Habilitar un perfil para un
        // documento es sumar esta línea a ROLE_PERMISSIONS, abajo.
        'cotecu.documento.lista-cotejo-curriculo',
    ];

    /**
     * Permisos retirados del módulo: se revocan de los roles y se
     * borran para que no queden sueltos en la base.
     */
    private const REMOVED_PERMISSIONS = [
        'cotecu.plan.review',
    ];

    /**
     * Asignación rol institucional => permisos de COTECU.
     * El alumno no recibe permisos hasta que se decida su acceso al módulo.
     *
     * cotecu.plan.upload: lo recibe el rol director_escuela (agrega
     * planes desde la pantalla Planes curriculares) y, a nivel de
     * usuario, el director de COTECU (el profesor convocado para una
     * nueva currícula, ver CotecuDemoSeeder). El botón de la pantalla
     * Planes curriculares pide además el rol director_escuela, así que
     * el director de COTECU no lo ve.
     *
     * Los permisos cotecu.documento.* controlan fila por fila la
     * pantalla Documentos oficiales: hoy el documento sembrado lo ve
     * solo el director de escuela; cuando se decida que otro perfil
     * también lo vea, se agrega su permiso a la fila de ese rol.
     */
    private const ROLE_PERMISSIONS = [
        'director_escuela' => [
            'cotecu.view',
            'cotecu.silabo.list',
            'cotecu.plan.list',
            'cotecu.plan.upload',
            'cotecu.documento.lista-cotejo-curriculo',
        ],
        'secretaria' => [
            'cotecu.view',
            'cotecu.silabo.list',
            'cotecu.plan.list',
        ],
        'profesor' => [
            'cotecu.view',
            'cotecu.silabo.upload',
            'cotecu.plan.list',
        ],
        'alumno' => [],
    ];

    public function run(): void
    {
        $missing = collect(self::ROLE_PERMISSIONS)
            ->keys()
            ->reject(fn (string $role): bool => Role::where('name', $role)
                ->where('guard_name', 'web')
                ->exists(),
            )
            ->values();

        if ($missing->isNotEmpty()) {
            $this->command?->error(
                'Faltan roles institucionales: '.$missing->implode(', ').
                '. Ejecuta primero `php artisan db:seed` (DatabaseSeeder) y vuelve a intentarlo.',
            );

            return;
        }

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        foreach (self::ROLE_PERMISSIONS as $role => $permissions) {
            if ($permissions === []) {
                continue;
            }

            Role::findByName($role, 'web')->givePermissionTo($permissions);
        }

        // Solo lo que exista: revocar un permiso ya borrado lanza
        // "There is no permission named ..." y aborta el seeder.
        Permission::whereIn('name', self::REMOVED_PERMISSIONS)
            ->get()
            ->each(function (Permission $permiso): void {
                Role::whereIn('name', array_keys(self::ROLE_PERMISSIONS))
                    ->where('guard_name', 'web')
                    ->get()
                    ->each(fn (Role $role) => $role->revokePermissionTo($permiso));

                $permiso->delete();
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Permisos de COTECU sincronizados con los roles institucionales.');
    }
}
