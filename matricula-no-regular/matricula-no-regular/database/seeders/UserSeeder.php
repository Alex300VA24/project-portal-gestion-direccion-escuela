<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\DataStore;
use Illuminate\Database\Seeder;

/**
 * Crea (o restablece) los 4 usuarios de acceso. Es idempotente: volver a ejecutarlo
 * deja cada cuenta activa, con su rol y con la contraseña inicial.
 * IMPORTANTE: cambiar estas contraseñas antes de usar el sistema fuera de desarrollo.
 */
class UserSeeder extends Seeder
{
    public const PASSWORD = 'Portal2026!';

    public function run(): void
    {
        $director = app(DataStore::class)->settings()['director'];

        $usuarios = [
            [User::DIRECTOR, $director, 'director@portal.local'],
            [User::SECRETARIA, 'Secretaría Académica', 'secretaria@portal.local'],
            [User::PROFESOR, 'Profesor', 'profesor@portal.local'],
            [User::ALUMNO, 'Alumno', 'alumno@portal.local'],
        ];

        foreach ($usuarios as [$role, $name, $email]) {
            $u = User::firstOrNew(['email' => $email]);
            $u->forceFill([
                'name' => $name,
                'role' => $role,
                'active' => true,
                'email_verified_at' => now(),
                'password' => self::PASSWORD, // el cast "hashed" lo cifra
            ])->save();
        }

        if ($this->command) {
            $this->command->info('Usuarios del portal listos:');
            $this->command->table(
                ['Rol', 'Correo', 'Contraseña'],
                array_map(fn ($u) => [User::ROLES[$u[0]], $u[2], self::PASSWORD], $usuarios)
            );
        }
    }
}
