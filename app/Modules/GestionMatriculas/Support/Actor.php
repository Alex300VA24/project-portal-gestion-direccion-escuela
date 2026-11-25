<?php

namespace App\Modules\GestionMatriculas\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Identidad académica del usuario que entró: el correo del login es el correo institucional de
 * seguridad.usuario, y de ahí se llega a la persona, el estudiante o el docente.
 */
final class Actor
{
    public function __construct(
        public readonly ?int $idUsuario,
        public readonly ?int $idEstudiante,
        public readonly ?int $idDocente,
    ) {}

    public static function de(User $user): self
    {
        $usuario = DB::table('seguridad.usuario')->where('correo_institucional', $user->email)->first(['id_usuario', 'id_persona']);
        if (! $usuario) {
            return new self(null, null, null);
        }

        $persona = $usuario->id_persona;
        $estudiante = $persona ? DB::table('core.estudiante')->where('id_persona', $persona)->orderBy('id_estudiante')->value('id_estudiante') : null;
        $docente = $persona ? DB::table('core.docente')->where('id_persona', $persona)->value('id_docente') : null;

        return new self((int) $usuario->id_usuario, $estudiante ? (int) $estudiante : null, $docente ? (int) $docente : null);
    }

    public function exigirUsuario(): int
    {
        abort_if($this->idUsuario === null, 403, 'Tu cuenta no tiene una identidad institucional en el portal.');

        return $this->idUsuario;
    }
}
