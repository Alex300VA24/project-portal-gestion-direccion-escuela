<?php

namespace App\Modules\Calidad\Support;

/**
 * Vocabulario único de la interfaz: etiqueta en español y tono visual (is-success|warning|danger|neutral).
 * Los estados se expresan con texto además de color.
 */
final class Labels
{
    /** @var array<string, array{slug: string, label: string, short: string}> */
    public const MARCOS = [
        'UNT' => ['slug' => 'unt', 'label' => 'Calidad UNT', 'short' => 'UNT'],
        'ICACIT' => ['slug' => 'icacit', 'label' => 'ICACIT', 'short' => 'ICACIT'],
        'SINEACE' => ['slug' => 'sineace', 'label' => 'SINEACE', 'short' => 'SINEACE'],
        'EXTRA' => ['slug' => 'extras', 'label' => 'Extras propuestos', 'short' => 'Extra'],
    ];

    /** @return array{slug: string, label: string, short: string} */
    public static function marco(string $key): array
    {
        return self::MARCOS[$key] ?? ['slug' => strtolower($key), 'label' => $key, 'short' => $key];
    }

    public static function marcoFromSlug(string $slug): ?string
    {
        foreach (self::MARCOS as $key => $marco) {
            if ($marco['slug'] === $slug) {
                return $key;
            }
        }

        return null;
    }

    /** @return array{string, string} [texto, tono] */
    public static function nodeState(string $key): array
    {
        return match ($key) {
            'pendiente_carga' => ['Pendiente de carga', 'neutral'],
            'sin_indicador' => ['Sin indicador vinculado', 'warning'],
            'sin_medicion' => ['Sin medición', 'warning'],
            'sin_evidencia' => ['Sin evidencia', 'warning'],
            'sin_evaluar' => ['Sin evaluar', 'neutral'],
            'evaluado' => ['Evaluado', 'success'],
            'medido' => ['Con medición', 'success'],
            'parcial' => ['Medición parcial', 'warning'],
            default => [$key, 'neutral'],
        };
    }

    /** @return array<string, string> */
    public static function nodeStateOptions(bool $process = false): array
    {
        return $process
            ? ['sin_medicion' => 'Sin medición', 'parcial' => 'Medición parcial', 'medido' => 'Con medición']
            : [
                'pendiente_carga' => 'Pendiente de carga',
                'sin_indicador' => 'Sin indicador vinculado',
                'sin_medicion' => 'Sin medición',
                'sin_evidencia' => 'Sin evidencia',
                'sin_evaluar' => 'Sin evaluar',
                'evaluado' => 'Evaluado',
            ];
    }

    /** @return array{string, string} */
    public static function evaluation(?string $state): array
    {
        return match ($state) {
            'cumple' => ['Cumple (evaluación humana)', 'success'],
            'cumple_parcial' => ['Cumple parcialmente', 'warning'],
            'no_cumple' => ['No cumple', 'danger'],
            'no_aplica' => ['No aplica', 'neutral'],
            'en_revision' => ['En revisión', 'neutral'],
            default => ['Sin evaluar', 'neutral'],
        };
    }

    /** @return array{string, string} */
    public static function verification(?string $state): array
    {
        return match ($state) {
            'verificado' => ['Verificado', 'success'],
            'preliminar' => ['Preliminar', 'warning'],
            'parcial' => ['Parcial', 'warning'],
            'propuesto' => ['Propuesto', 'neutral'],
            default => ['Pendiente de validación', 'danger'],
        };
    }

    /** @return array{string, string} */
    public static function dataState(?string $state): array
    {
        return match ($state) {
            'validado' => ['Dato validado', 'success'],
            'sin_validar' => ['Dato sin validar', 'warning'],
            'observado' => ['Dato observado', 'warning'],
            'no_calculable' => ['No calculable', 'danger'],
            'pendiente_definicion' => ['Cálculo pendiente de definición', 'neutral'],
            'sin_datos' => ['Sin datos', 'neutral'],
            default => ['Sin medición', 'neutral'],
        };
    }

    /** @return array{string, string} */
    public static function target(string $state): array
    {
        return match ($state) {
            'meta_alcanzada' => ['Meta alcanzada', 'success'],
            'en_riesgo' => ['Meta en riesgo', 'warning'],
            'meta_no_alcanzada' => ['Meta no alcanzada', 'danger'],
            'sin_meta' => ['Sin meta validada', 'neutral'],
            default => ['Sin resultado', 'neutral'],
        };
    }

    public static function relation(?string $relation): string
    {
        return match ($relation) {
            'directa' => 'Directa',
            'parcial' => 'Parcial',
            'contextual' => 'Contextual',
            default => '—',
        };
    }

    /** @return array{string, string} */
    public static function review(?string $state): array
    {
        return match ($state) {
            'aprobada' => ['Aprobada', 'success'],
            'rechazada' => ['Rechazada', 'danger'],
            default => ['Pendiente de revisión', 'neutral'],
        };
    }

    /** @return array{string, string} */
    public static function evidenceState(?string $state): array
    {
        return match ($state) {
            'validada' => ['Validada', 'success'],
            'observada' => ['Observada', 'warning'],
            'rechazada' => ['Rechazada', 'danger'],
            default => ['Pendiente de validación', 'neutral'],
        };
    }

    public static function calculation(?string $type): string
    {
        return match ($type) {
            'razon_porcentual' => 'Razón en porcentaje',
            'razon' => 'Razón simple',
            'conteo' => 'Conteo',
            'cualitativo' => 'Evaluación cualitativa',
            default => 'Cálculo por definir',
        };
    }

    public static function requirementType(?string $type): string
    {
        return match ($type) {
            'criterio' => 'Criterio',
            'estandar' => 'Estándar',
            'atributo' => 'Atributo del graduado',
            'evidencia_exigida' => 'Evidencia exigida',
            default => 'Exigencia',
        };
    }

    public static function accessLevel(?string $level): string
    {
        return match ($level) {
            'comite' => 'Comité de calidad',
            'restringido' => 'Restringido',
            default => 'Institucional',
        };
    }
}
