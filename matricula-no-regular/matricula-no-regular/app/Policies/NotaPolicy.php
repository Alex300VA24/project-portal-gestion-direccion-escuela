<?php

namespace App\Policies;

use App\Models\CursoProfesor;
use App\Models\Nota;
use App\Models\User;

/**
 * - Alumno: edita/elimina solo SUS notas y únicamente mientras no estén validadas.
 * - Profesor: revisa (valida/observa) las notas de los cursos que tiene asignados; no modifica el valor.
 * - Director: solo consulta (sin habilidades de escritura).
 */
class NotaPolicy
{
    public function update(User $user, Nota $nota): bool
    {
        return $user->hasRole(User::ALUMNO)
            && $nota->user_id === $user->id
            && ! $nota->validada();
    }

    public function delete(User $user, Nota $nota): bool
    {
        return $this->update($user, $nota);
    }

    public function revisar(User $user, Nota $nota): bool
    {
        return $user->hasRole(User::PROFESOR)
            && CursoProfesor::where('user_id', $user->id)->where('curso', $nota->curso)->exists();
    }
}
