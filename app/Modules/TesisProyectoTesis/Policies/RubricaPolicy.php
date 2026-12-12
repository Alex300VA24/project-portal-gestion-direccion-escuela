<?php

namespace App\Modules\TesisProyectoTesis\Policies;

use App\Models\User;
use App\Modules\TesisProyectoTesis\Models\Rubrica;
use App\Modules\TesisProyectoTesis\Services\IdentidadService;

/**
 * Gestión de la rúbrica por versiones: solo el Director de Escuela (con usuario académico vinculado).
 * El borrador solo lo ve y lo edita él; asesores y jurados usan únicamente versiones publicadas.
 */
final class RubricaPolicy
{
    public function __construct(private readonly IdentidadService $identidad) {}

    /** Ver la pantalla «Rúbrica», crear el borrador y publicarlo. */
    public function gestionar(User $user): bool
    {
        return $user->hasRole('director_escuela') && $this->identidad->actual($user) !== null;
    }

    /** Editar una versión concreta: solo si es el borrador. */
    public function editar(User $user, Rubrica $rubrica): bool
    {
        return $rubrica->esBorrador() && $this->gestionar($user);
    }

    /** Consultar una versión publicada (vigente o histórica). El borrador se consulta desde su propia pantalla. */
    public function ver(User $user, Rubrica $rubrica): bool
    {
        return ! $rubrica->esBorrador() && $this->gestionar($user);
    }
}
