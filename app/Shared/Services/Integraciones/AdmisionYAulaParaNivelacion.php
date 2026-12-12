<?php

namespace App\Shared\Services\Integraciones;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Contrato de recepción trazable para datos de Admisión (F1) y evaluaciones
 * oficiales de Nivelación (F3), preparado para integrarse con futuros módulos
 * externos o mediante carga CSV / registro administrativo con procedencia.
 */
final class AdmisionYAulaParaNivelacion
{
    /**
     * Normaliza la procedencia exigida en entregas oficiales de Admisión o Nivelación.
     *
     * @param  array<string, mixed>  $datos
     * @return array{fuente:string,referencia:string,fecha_corte:string,observado_en:string,valido_hasta:?string}
     */
    public function validarProcedencia(array $datos, string $tipo = 'F1'): array
    {
        $fuente = trim((string) ($datos['fuente'] ?? ''));
        $referencia = trim((string) ($datos['referencia'] ?? ''));
        if ($fuente === '' || strlen($referencia) < 3) {
            throw ValidationException::withMessages([
                'procedencia' => "La recepción oficial {$tipo} requiere fuente y referencia verificables.",
            ]);
        }

        $fechaCorte = trim((string) ($datos['fecha_corte'] ?? now('America/Lima')->toDateString()));
        $observado = trim((string) ($datos['observado_en'] ?? $fechaCorte.' 08:00:00'));

        return [
            'fuente' => mb_substr($fuente, 0, 120),
            'referencia' => mb_substr($referencia, 0, 250),
            'fecha_corte' => CarbonImmutable::parse($fechaCorte, 'America/Lima')->toDateString(),
            'observado_en' => CarbonImmutable::parse($observado, 'America/Lima')->toIso8601String(),
            'valido_hasta' => ! empty($datos['valido_hasta'])
                ? CarbonImmutable::parse((string) $datos['valido_hasta'], 'America/Lima')->toDateString()
                : null,
        ];
    }

    /**
     * Parsea filas CSV de F1: codigo_estudiante,dimension,puntaje,escala_min,escala_max,anio_ingreso,modalidad,colegio
     * Distingue estrictamente "0" numérico de cadena vacía o ausente.
     *
     * @return array<string, list<array<string, mixed>>> agrupado por codigo_estudiante
     */
    public function parsearCsvF1(string $contenido): array
    {
        $lineas = preg_split("/\r\n|\n|\r/", trim($contenido)) ?: [];
        if (count($lineas) < 2) {
            throw ValidationException::withMessages(['csv' => 'El archivo CSV de F1 requiere cabecera y al menos una fila.']);
        }

        $cabecera = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv((string) array_shift($lineas)));
        $requeridas = ['codigo_estudiante', 'dimension', 'puntaje'];
        foreach ($requeridas as $col) {
            if (! in_array($col, $cabecera, true)) {
                throw ValidationException::withMessages(['csv' => "Falta la columna obligatoria {$col} en el CSV F1."]);
            }
        }

        $agrupado = [];
        foreach ($lineas as $linea) {
            if (trim((string) $linea) === '') {
                continue;
            }
            $valores = str_getcsv((string) $linea);
            $fila = [];
            foreach ($cabecera as $idx => $col) {
                $fila[$col] = isset($valores[$idx]) ? trim((string) $valores[$idx]) : null;
            }
            $cod = (string) ($fila['codigo_estudiante'] ?? '');
            if ($cod === '') {
                continue;
            }
            $puntajeBruto = $fila['puntaje'] ?? null;
            $puntaje = ($puntajeBruto !== null && $puntajeBruto !== '' && is_numeric($puntajeBruto))
                ? (float) $puntajeBruto
                : $puntajeBruto;

            $agrupado[$cod][] = [
                'dimension' => (string) ($fila['dimension'] ?? ''),
                'puntaje' => $puntaje === '' ? null : $puntaje,
                'escala_min' => isset($fila['escala_min']) && $fila['escala_min'] !== '' ? (float) $fila['escala_min'] : null,
                'escala_max' => isset($fila['escala_max']) && $fila['escala_max'] !== '' ? (float) $fila['escala_max'] : null,
                'anio_ingreso' => isset($fila['anio_ingreso']) && $fila['anio_ingreso'] !== '' ? (int) $fila['anio_ingreso'] : null,
                'modalidad' => $fila['modalidad'] ?? null,
                'colegio' => $fila['colegio'] ?? null,
                'verificada' => true,
            ];
        }

        return $agrupado;
    }

    /**
     * Parsea filas CSV de calificaciones oficiales: codigo_estudiante,criterio,nota_inicial,nota_final
     *
     * @return list<array{codigo_estudiante:string,criterio:string,nota_inicial:?float,nota_final:?float}>
     */
    public function parsearCsvResultados(string $contenido): array
    {
        $lineas = preg_split("/\r\n|\n|\r/", trim($contenido)) ?: [];
        if (count($lineas) < 2) {
            throw ValidationException::withMessages(['csv' => 'El CSV de resultados requiere cabecera y filas.']);
        }
        $cabecera = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv((string) array_shift($lineas)));
        foreach (['codigo_estudiante', 'criterio', 'nota_final'] as $col) {
            if (! in_array($col, $cabecera, true)) {
                throw ValidationException::withMessages(['csv' => "Falta la columna {$col} en el CSV de resultados."]);
            }
        }

        $salida = [];
        foreach ($lineas as $linea) {
            if (trim((string) $linea) === '') {
                continue;
            }
            $valores = str_getcsv((string) $linea);
            $fila = [];
            foreach ($cabecera as $idx => $col) {
                $fila[$col] = isset($valores[$idx]) ? trim((string) $valores[$idx]) : null;
            }
            $cod = (string) ($fila['codigo_estudiante'] ?? '');
            $crit = (string) ($fila['criterio'] ?? '');
            if ($cod === '' || $crit === '') {
                continue;
            }
            $ini = $fila['nota_inicial'] ?? null;
            $fin = $fila['nota_final'] ?? null;
            $salida[] = [
                'codigo_estudiante' => $cod,
                'criterio' => $crit,
                'nota_inicial' => ($ini !== null && $ini !== '' && is_numeric($ini)) ? (float) $ini : null,
                'nota_final' => ($fin !== null && $fin !== '' && is_numeric($fin)) ? (float) $fin : null,
            ];
        }

        return $salida;
    }
}
