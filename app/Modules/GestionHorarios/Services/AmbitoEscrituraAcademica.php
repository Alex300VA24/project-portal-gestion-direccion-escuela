<?php

namespace App\Modules\GestionHorarios\Services;

use App\Models\User;
use Illuminate\Database\ConnectionInterface;

/** Comprueba la pertenencia académica del curso al catálogo del módulo. */
final class AmbitoEscrituraAcademica
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function autorizarCurso(User $usuario, int $cursoPlan): void
    {
        $escuelas = (new AmbitoConsultaAdministrativa)->escuelas($usuario);
        if ($escuelas === []) {
            PlanificacionSedes::rechazar('No hay un contexto académico de Informática registrado.');
        }
        $permitido = $this->db->table('core.curso_plan as cp')->join('core.plan_estudios as p', 'p.id_plan', '=', 'cp.id_plan')->where('cp.id_curso_plan', $cursoPlan)->whereIn('p.id_escuela', $escuelas)->sharedLock()->exists();
        abort_unless($permitido, 404);
    }
}
