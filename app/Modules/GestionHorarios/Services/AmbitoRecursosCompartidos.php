<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Resuelve únicamente IDs de recursos para una escuela y periodo comprobados.
 * No autoriza a leer disponibilidad, restricciones, ocupación ni sesiones globales.
 */
final class AmbitoRecursosCompartidos
{
    public function consultar(User $usuario, int $escuela, int $periodo): ?array
    {
        if ($escuela < 1 || $periodo < 1 || ! $usuario->hasAnyRole(['director_escuela', 'secretaria']) || ! in_array($escuela, ContextoAcademicoHorarios::escuelas(), true)) {
            return null;
        }
        $db = DB::connection();

        return ['escuela_id' => $escuela, 'periodo_id' => $periodo,
            'docentes' => $db->table('core.docente')->whereRaw('upper(estado)=?', ['ACTIVO'])->pluck('id_docente')->map(fn ($id) => (int) $id)->all(),
            'ambientes' => $db->table('core.ambiente')->whereRaw('upper(estado)=?', ['ACTIVO'])->pluck('id_ambiente')->map(fn ($id) => (int) $id)->all()];
    }

    public function incluyeIdentificadorDocente(User $usuario, int $escuela, int $periodo, int $docente): bool
    {
        return $docente > 0 && in_array($docente, $this->consultar($usuario, $escuela, $periodo)['docentes'] ?? [], true);
    }

    public function incluyeIdentificadorAmbiente(User $usuario, int $escuela, int $periodo, int $ambiente): bool
    {
        return $ambiente > 0 && in_array($ambiente, $this->consultar($usuario, $escuela, $periodo)['ambientes'] ?? [], true);
    }

    /** @return list<int>|null */
    private function idsValidos(mixed $ids): ?array
    {
        if (! is_array($ids) || ! array_is_list($ids)) {
            return null;
        }
        foreach ($ids as $id) {
            if (! is_int($id) || $id <= 0) {
                return null;
            }
        }

        return array_values(array_unique($ids));
    }
}
