<?php

namespace App\Modules\SeguimientoEstudiante\Services\Secretaria;

use Illuminate\Support\Facades\DB;

final class SincronizacionFuentes
{
    private const TABLA = 'seguimiento_estudiante.fuente_sincronizacion';

    public function registrarExito(
        string $fuente,
        ?int $escuela,
        ?int $periodo,
        string $origen,
        ?string $version = null,
        ?string $fechaCorte = null,
        ?string $detalle = null,
    ): void {
        $ahora = now('America/Lima')->toIso8601String();
        $clave = ['fuente' => $fuente, 'id_escuela' => $escuela, 'id_periodo' => $periodo];
        $existente = DB::table(self::TABLA)->where($clave)->first(['id']);
        $valores = [
            'origen' => $origen,
            'version' => $version,
            'fecha_corte' => $fechaCorte,
            'estado' => 'Vigente',
            'detalle' => $detalle,
            'ultima_verificacion_en' => $ahora,
            'ultimo_exito_en' => $ahora,
        ];

        if ($existente) {
            DB::table(self::TABLA)->where('id', $existente->id)->update($valores);

            return;
        }

        DB::table(self::TABLA)->insert($clave + $valores);
    }

    public function registrarFallo(string $fuente, ?int $escuela, ?int $periodo, string $origen, string $detalle): void
    {
        $ahora = now('America/Lima')->toIso8601String();
        $clave = ['fuente' => $fuente, 'id_escuela' => $escuela, 'id_periodo' => $periodo];
        $existente = DB::table(self::TABLA)->where($clave)->first(['id', 'ultimo_exito_en']);

        if ($existente) {
            DB::table(self::TABLA)->where('id', $existente->id)->update([
                'estado' => 'Error',
                'detalle' => $detalle,
                'ultima_verificacion_en' => $ahora,
            ]);

            return;
        }

        DB::table(self::TABLA)->insert($clave + [
            'origen' => $origen,
            'estado' => 'Error',
            'detalle' => $detalle,
            'ultima_verificacion_en' => $ahora,
            'ultimo_exito_en' => null,
        ]);
    }
}
