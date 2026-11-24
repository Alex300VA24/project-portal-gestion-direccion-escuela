<?php

namespace App\Modules\GestionPracticas\Database\Seeders;

use App\Models\User;
use App\Modules\GestionPracticas\Support\Acceso;
use Illuminate\Database\Seeder;

/**
 * Asigna a las cuentas base del portal el rol de Gestión de Prácticas que les corresponde:
 * la dirección administra, el profesor supervisa y el alumno practica. Es aditivo (no quita
 * los roles institucionales) e idempotente. Sin este rol el panel responde 403.
 */
class GestionPracticasCuentasBaseSeeder extends Seeder
{
    private const ROLES = [
        'director@portal.local' => Acceso::ADMINISTRADOR,
        'profesor@portal.local' => Acceso::SUPERVISOR,
        'alumno@portal.local' => Acceso::ESTUDIANTE,
    ];

    public function run(): void
    {
        $this->call(GestionPracticasAccesoSeeder::class);

        foreach (self::ROLES as $correo => $rol) {
            User::where('email', $correo)->first()?->assignRole($rol);
        }
    }
}
