<?php

namespace App\Modules\InvestigacionFormativa\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Vincula las cuentas base del portal con Investigación Formativa: la identidad académica de cada
 * cuenta y el alcance de escuela de la dirección y la secretaría. Sin esos vínculos el módulo
 * responde 403 («No existe una vinculación académica activa para este usuario»).
 *
 * Es idempotente. Requiere las cuentas base y la escuela del plan 2020 (CotecuDemoSeeder).
 */
class InvestigacionCuentasBaseSeeder extends Seeder
{
    public function run(): void
    {
        $escuela = DB::table('core.plan_estudios')->where('codigo', 'PLAN-INF-2020')->value('id_escuela');

        foreach (['director@portal.local', 'secretaria@portal.local', 'profesor@portal.local', 'alumno@portal.local'] as $correo) {
            $login = User::where('email', $correo)->first();
            $usuario = DB::table('seguridad.usuario')->where('correo_institucional', $correo)->value('id_usuario');
            if ($login === null || $usuario === null) {
                continue;
            }

            DB::table('investigacion_formativa.identidad_usuario')->updateOrInsert(
                ['user_id' => $login->id],
                ['id_usuario_seguridad' => $usuario, 'activo' => true],
            );

            if ($escuela === null) {
                continue;
            }
            if ($login->hasRole('director_escuela')) {
                DB::table('investigacion_formativa.director_escuela')->updateOrInsert(
                    ['user_id' => $login->id, 'id_escuela' => $escuela], ['activo' => true],
                );
            }
            if ($login->hasRole('secretaria')) {
                DB::table('investigacion_formativa.secretaria_escuela')->updateOrInsert(
                    ['user_id' => $login->id, 'id_escuela' => $escuela], ['activo' => true],
                );
            }
        }
    }
}
