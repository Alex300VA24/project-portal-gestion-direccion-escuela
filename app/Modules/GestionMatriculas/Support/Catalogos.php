<?php

namespace App\Modules\GestionMatriculas\Support;

/** Valores permitidos del seguimiento de la matrícula no regular. */
final class Catalogos
{
    public const CATEGORIAS = ['Académico', 'Personal', 'Administrativo'];

    public const MOTIVOS = ['Bajo rendimiento', 'Inasistencias', 'Cruce de horarios', 'Fallo en prerrequisitos', 'Motivos laborales', 'Motivos personales', 'Salud', 'Sin definir'];

    public const ESTADOS = ['Riesgo alto', 'En seguimiento', 'Sin contacto', 'Regularizado'];

    /** Nota mínima aprobatoria (la misma que usa v_historial_academico). */
    public const NOTA_APROBATORIA = 10.5;

    /** Días de anticipación con los que se avisa una revisión de seguimiento. */
    public const DIAS_ALERTA = 7;

    /** Componentes que se crean cuando una sección todavía no tiene criterios de evaluación. */
    public const COMPONENTES_BASE = [['Práctica calificada', 30], ['Examen parcial', 30], ['Examen final', 40]];

    /** Una tercera matrícula o más es la última oportunidad antes de la separación. */
    public static function estadoInicial(int $veces): string
    {
        return $veces >= 3 ? 'Riesgo alto' : 'En seguimiento';
    }
}
