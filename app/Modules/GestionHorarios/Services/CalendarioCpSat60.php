<?php

namespace App\Modules\GestionHorarios\Services;

/** Grilla semanal del contrato histórico CP-SAT. */
final class CalendarioCpSat60
{
    public const DIAS = ['LUNES', 'MARTES', 'MIERCOLES', 'JUEVES', 'VIERNES', 'SABADO'];

    public static function horas(): array
    {
        return array_values(array_diff(range(7, 19), [13]));
    }

    public static function bloques(): array
    {
        return array_map(fn (int $h, int $i) => [
            'nombre' => 'Bloque '.($i + 1), 'hora_inicio' => sprintf('%02d:00:00', $h),
            'hora_fin' => sprintf('%02d:00:00', $h + 1), 'orden' => $i + 1,
        ], self::horas(), array_keys(self::horas()));
    }

    public static function configuracion(): array
    {
        return ['dias' => self::DIAS, 'hora_inicial' => 7, 'hora_final' => 20,
            'receso' => ['inicio' => 13, 'fin' => 14],
            'bloques_hora_base' => array_map(fn ($h) => ['inicio' => $h, 'fin' => $h + 1], self::horas()),
            'sabados_por_ciclo' => array_fill_keys(array_map('strval', range(1, 10)), true)];
    }

    private static function segundos(string $hora): int
    {
        if (! preg_match('/^(\d{2}):(\d{2})(?::(\d{2})(?:\.0+)?)?$/D', $hora, $m)
            || (int) $m[1] > 23 || (int) $m[2] > 59 || (int) ($m[3] ?? 0) > 59) {
            throw new \InvalidArgumentException('Hora inválida: '.$hora);
        }

        return (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) ($m[3] ?? 0);
    }

    /** Solo traslada horas completamente cubiertas por la unión de franjas originales. */
    public static function horasCubiertas(array $franjas): array
    {
        $intervalos = [];
        foreach ($franjas as $f) {
            $a = self::segundos($f[0]);
            $b = self::segundos($f[1]);
            if ($b <= $a) {
                throw new \InvalidArgumentException('Intervalo de disponibilidad inválido.');
            }
            $intervalos[] = [$a, $b];
        }
        sort($intervalos);
        $union = [];
        foreach ($intervalos as [$a, $b]) {
            $i = count($union) - 1;
            if ($i >= 0 && $a <= $union[$i][1]) {
                $union[$i][1] = max($union[$i][1], $b);
            } else {
                $union[] = [$a, $b];
            }
        }
        return array_values(array_filter(self::horas(), function ($h) use ($union) {
            foreach ($union as [$a, $b]) {
                if ($a <= $h * 3600 && ($h + 1) * 3600 <= $b) {
                    return true;
                }
            }
            return false;
        }));
    }
}
