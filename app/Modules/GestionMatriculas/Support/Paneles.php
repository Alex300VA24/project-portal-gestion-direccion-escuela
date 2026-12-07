<?php

namespace App\Modules\GestionMatriculas\Support;

use App\Models\User;

final class Paneles
{
    public const RUTAS = [
        'director_escuela' => 'gestion-matriculas.coordinacion.index',
        'secretaria' => 'gestion-matriculas.coordinacion.index',
        'profesor' => 'gestion-matriculas.profesor.secciones',
        'alumno' => 'gestion-matriculas.alumno.notas',
    ];

    public static function rutaPara(User $usuario): ?string
    {
        foreach (self::RUTAS as $rol => $ruta) {
            if ($usuario->hasRole($rol)) {
                return $ruta;
            }
        }

        return null;
    }
}
