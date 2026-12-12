<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use App\Modules\GestionHorarios\Contracts\ProveedorIdentidadDocente;
use Illuminate\Support\Facades\DB;

/** Consume el vínculo usuario institucional → persona → docente del portal. */
final class IdentidadDocentePortal implements ProveedorIdentidadDocente
{
    public function docenteId(User $usuario): ?int
    {
        if (! $usuario->exists || ! $usuario->hasRole('profesor', 'web')) {
            return null;
        }
        $correo = User::query()->whereKey($usuario->getKey())->value('email');
        if (! is_string($correo) || $correo !== $usuario->email) {
            return null;
        }
        $ids = DB::table('seguridad.usuario as u')->join('core.docente as d', 'd.id_persona', '=', 'u.id_persona')
            ->where('u.correo_institucional', $correo)->whereRaw('upper(u.estado) = ?', ['ACTIVO'])->whereRaw('upper(d.estado) = ?', ['ACTIVO'])->pluck('d.id_docente');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }
}
