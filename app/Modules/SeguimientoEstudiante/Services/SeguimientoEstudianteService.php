<?php

namespace App\Modules\SeguimientoEstudiante\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class SeguimientoEstudianteService
{
    public function personaVinculada(User $user): int
    {
        $persona = $this->personaActual($user);
        throw_if($persona === null, AuthorizationException::class, 'Tu cuenta aún no tiene una identidad académica vinculada.');

        return $persona;
    }

    public function personaActual(User $user): ?int
    {
        $persona = DB::table('seguimiento_estudiante.identidad_cuenta')
            ->where('id_usuario', $user->getKey())
            ->whereNotExists(DB::table('seguridad.usuario as institucional')
                ->whereColumn('institucional.id_persona', 'identidad_cuenta.id_persona')
                ->where('institucional.estado', '<>', 'Activo'))
            ->whereNotExists(DB::table('seguridad.usuario as otra')
                ->whereRaw('lower(otra.correo_institucional) = lower(?)', [$user->email])
                ->whereColumn('otra.id_persona', '<>', 'identidad_cuenta.id_persona'))
            ->where(function ($vigencia) use ($user) {
                $vigencia->whereNotExists(DB::table(GestionAccesos::HISTORIAL)
                    ->whereColumn('cuenta', 'identidad_cuenta.id_usuario')->where('operacion', 'identidad.alta'))
                    ->orWhereExists(DB::table('seguridad.usuario as fuente')
                        ->whereColumn('fuente.id_persona', 'identidad_cuenta.id_persona')
                        ->whereRaw('lower(fuente.correo_institucional) = lower(?)', [$user->email])
                        ->where('fuente.estado', 'Activo'));
            })
            ->value('id_persona');

        return $persona === null ? null : (int) $persona;
    }
}
