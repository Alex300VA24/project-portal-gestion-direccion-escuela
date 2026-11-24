<?php

namespace App\Shared\Database\Seeders;

/**
 * Trayectoria académica de los 12 estudiantes de demostración (PortalBaseSeeder).
 *
 * Los seeders de Pre Matrícula, Matricular no Regular y Seguimiento al Estudiante cargan datos
 * sobre las mismas personas. Para que las notas, las matrículas y las alertas cuenten la misma
 * historia, los tres derivan sus cifras de esta tabla. Es una clase de datos sin acceso a la base,
 * por eso puede vivir en app/Shared y usarla cualquier módulo.
 */
final class TrayectoriaDemo
{
    public const NOTA_MINIMA = 11;

    /** Créditos de los cursos del primer ciclo (plan 2020). */
    public const CREDITOS = ['INF-101' => 3, 'MAT-101' => 4, 'INF-102' => 2, 'INF-103' => 2, 'MAT-102' => 4];

    /** Prerrequisito de cada curso del segundo ciclo que depende del primero. */
    public const REQUISITO = ['INF-201' => 'INF-101', 'INF-202' => 'INF-101', 'MAT-201' => 'MAT-101', 'MAT-202' => 'MAT-101'];

    /** Cursos del segundo ciclo que se dictan en 2026-II. */
    public const CICLO_2 = ['INF-201', 'MAT-201', 'INF-202', 'INF-203', 'MAT-202'];

    /**
     * Nota final de 2026-I por estudiante, en el orden INF-101, MAT-101, INF-102, INF-103, MAT-102.
     *
     * @var array<string, list<int>>
     */
    private const NOTAS_2026_I = [
        '2026010001' => [14, 13, 15, 12, 12], '2026010002' => [17, 16, 18, 16, 15], '2026010003' => [9, 8, 13, 10, 9],
        '2026010004' => [15, 14, 16, 13, 14], '2026010005' => [8, 10, 9, 12, 7], '2026010006' => [18, 17, 19, 17, 16],
        '2026010007' => [13, 12, 14, 11, 12], '2026010008' => [14, 15, 13, 14, 13], '2026010009' => [8, 9, 10, 8, 9],
        '2026010010' => [16, 15, 17, 15, 16], '2026010011' => [12, 11, 13, 9, 11], '2026010012' => [13, 12, 14, 12, 13],
    ];

    /** @return list<string> códigos universitarios */
    public static function estudiantes(): array
    {
        return array_keys(self::NOTAS_2026_I);
    }

    /** @return array<string, int> nota de 2026-I por código de curso */
    public static function notas(string $estudiante): array
    {
        return array_combine(array_keys(self::CREDITOS), self::NOTAS_2026_I[$estudiante]);
    }

    /**
     * Cursos que lleva en 2026-II: repite los desaprobados del primer ciclo y sigue con los del
     * segundo ciclo cuyo prerrequisito aprobó.
     *
     * @return list<string>
     */
    public static function cursosEnCurso(string $estudiante): array
    {
        $notas = self::notas($estudiante);
        $repite = array_keys(array_filter($notas, fn (int $nota): bool => $nota < self::NOTA_MINIMA));
        $avanza = array_values(array_filter(
            self::CICLO_2,
            fn (string $curso): bool => ! isset(self::REQUISITO[$curso]) || $notas[self::REQUISITO[$curso]] >= self::NOTA_MINIMA,
        ));

        return [...$repite, ...$avanza];
    }

    /** @return array{promedio: float, aprobados: int, desaprobados: int, condicion: string} */
    public static function situacion(string $estudiante): array
    {
        $aprobados = $desaprobados = $ponderado = 0;
        foreach (self::notas($estudiante) as $curso => $nota) {
            $ponderado += $nota * self::CREDITOS[$curso];
            $nota >= self::NOTA_MINIMA ? $aprobados += self::CREDITOS[$curso] : $desaprobados += self::CREDITOS[$curso];
        }
        $promedio = round($ponderado / array_sum(self::CREDITOS), 2);

        return [
            'promedio' => $promedio,
            'aprobados' => $aprobados,
            'desaprobados' => $desaprobados,
            'condicion' => $promedio < 11 ? 'En riesgo' : ($promedio >= 15 ? 'Destacado' : 'Regular'),
        ];
    }
}
