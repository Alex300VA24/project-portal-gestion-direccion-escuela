<?php

namespace App\Services\Portal;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class PortalActivity
{
    /** @return array<string, Collection> */
    public function forRoles(User $user, array $roles): array
    {
        $activity = array_fill_keys($roles, collect());
        if ($roles === [] || DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('comun.notificacion')) {
            return $activity;
        }

        $catalog = collect(config('portal.modules'))->keyBy('schema');
        $notices = DB::table('comun.notificacion as n')
            ->join('seguridad.usuario as u', 'u.id_usuario', '=', 'n.id_usuario_destino')
            ->join('seguridad.modulo_sistema as m', 'm.id_modulo', '=', 'n.id_modulo')
            ->where('u.correo_institucional', $user->email)
            ->where('u.estado', '<>', 'Inactivo')
            ->where('m.activo', true)
            ->orderByDesc('n.creada_en')
            ->orderByDesc('n.id_notificacion');

        foreach ($roles as $role) {
            $schemas = collect(config("portal.roles.{$role}.modules"))->map(fn ($code) => config("portal.modules.{$code}.schema"));
            $activity[$role] = (clone $notices)->whereIn('m.esquema', $schemas)->limit(6)
                ->get(['m.esquema', 'n.titulo', 'n.mensaje', 'n.creada_en', 'n.leida_en'])
                ->map(fn ($notice) => ['notice' => $notice, 'module' => $catalog[$notice->esquema]]);
        }

        return $activity;
    }
}
