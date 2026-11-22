<?php

namespace App\Modules\Calidad\Database\Catalog;

use RuntimeException;

/**
 * Lee la semilla `catalogo_inicial.json` (extraída de la matriz de trabajo Excel) y la
 * transforma en estructuras listas para sembrar. La matriz es PRELIMINAR: nada de lo que
 * produce esta clase es normativa certificada ni cumplimiento.
 */
final class MatrizCatalog
{
    public const FUENTE_MATRIZ = 'Matriz de trabajo preliminar UNT/ICACIT/SINEACE (Excel)';

    public const ICACIT_URL = 'https://icacit.org.pe/posgrado/ingenieria.html';

    public const ICACIT_ADENDAS_URL = 'https://icacit.org.pe/adendas-a-los-documentos-de-acreditacion-icacit-pregrado-del-ciclo-de-evaluacion-2027/';

    public const SINEACE_URL = 'https://www.gob.pe/institucion/sineace/normas-legales/7903888-000059-2026-sineace-cosusineace-p';

    /** @var array<string, mixed>|null */
    private static ?array $data = null;

    /** @return array<string, mixed> */
    public static function data(): array
    {
        if (self::$data === null) {
            $path = __DIR__.'/catalogo_inicial.json';
            $decoded = json_decode((string) file_get_contents($path), true);

            if (! is_array($decoded)) {
                throw new RuntimeException("catalogo_inicial.json inválido: {$path}");
            }

            self::$data = $decoded;
        }

        return self::$data;
    }

    /** Criterios C1–C9, atributos AG-I01–AG-I11 (hijos de C3) y exigencias P-I01–P-I04 (hijas de C5). @return list<array<string, mixed>> */
    public static function icacitRequisitos(): array
    {
        $rows = [];
        $orden = 0;

        foreach (self::data()['icacit_criterios'] as $row) {
            $rows[] = [
                'codigo' => $row['Código'],
                'padre' => null,
                'tipo' => 'criterio',
                'nombre' => $row['Criterio'],
                'texto' => $row['Requisito resumido'],
                'evidencia' => $row['Evidencias por recopilar'],
                'cobertura' => $row['Cobertura estimada'],
                'orden' => ++$orden,
            ];
        }

        foreach (self::data()['icacit_atributos'] as $row) {
            $rows[] = [
                'codigo' => $row['Código'],
                'padre' => 'C3',
                'tipo' => 'atributo',
                'nombre' => $row['Atributo oficial 2027'],
                'texto' => 'Evaluación sugerida: '.$row['Evaluación sugerida'],
                'evidencia' => $row['Evidencia'],
                'cobertura' => $row['Condición'],
                'orden' => ++$orden,
            ];
        }

        foreach (self::data()['icacit_curriculo'] as $row) {
            $rows[] = [
                'codigo' => $row['Código'],
                'padre' => 'C5',
                'tipo' => 'otro',
                'nombre' => $row['Exigencia ICACIT 2027'],
                'texto' => 'Verificación pendiente: '.$row['Verificación pendiente'],
                'evidencia' => null,
                'cobertura' => 'Por verificar',
                'orden' => ++$orden,
            ];
        }

        return $rows;
    }

    /** Estándares E1–E10. @return list<array<string, mixed>> */
    public static function sineaceRequisitos(): array
    {
        $rows = [];

        foreach (self::data()['sineace_estandares'] as $index => $row) {
            $rows[] = [
                'codigo' => $row['Código'],
                'padre' => null,
                'tipo' => 'estandar',
                'nombre' => $row['Nombre oficial del estándar'],
                'texto' => $row['Área principal'].'. '.$row['Nivel de precisión'].'.',
                'evidencia' => $row['Evidencia sugerida'],
                'cobertura' => $row['Cobertura estimada'],
                'orden' => $index + 1,
            ];
        }

        return $rows;
    }

    /**
     * Indicadores propuestos EXT-01…EXT-12 (no oficiales).
     *
     * @return list<array<string, mixed>>
     */
    public static function extras(): array
    {
        return array_map(static function (array $row): array {
            $formula = (string) $row['Fórmula propuesta'];
            $core = trim(preg_replace('/\s*\*\s*100\s*$/', '', $formula) ?? $formula);
            [$numerador, $denominador] = array_pad(array_map('trim', explode(' / ', $core, 2)), 2, null);

            return [
                'codigo' => $row['Código interno'],
                'nombre' => $row['Indicador propuesto'],
                'formula' => $formula,
                'numerador' => $numerador,
                'denominador' => $denominador,
                'icacit' => self::splitCodes($row['ICACIT']),
                'sineace' => self::splitCodes($row['SINEACE']),
                'evidencia' => $row['Evidencia'],
                'advertencia' => $row['Advertencia'],
            ];
        }, self::data()['indicadores_extra']);
    }

    /**
     * Correspondencias propuestas indicador → requisito, deduplicadas y con todas las hojas de origen.
     *
     * @return list<array{indicador: string, marco: string, requisito: string, fuentes: list<string>, nota: string}>
     */
    public static function correspondencias(): array
    {
        $links = [];
        $addLink = static function (string $indicador, string $marco, string $requisito, string $fuente, string $nota) use (&$links): void {
            $key = "{$marco}|{$requisito}|{$indicador}";
            $links[$key] ??= ['indicador' => $indicador, 'marco' => $marco, 'requisito' => $requisito, 'fuentes' => [], 'nota' => $nota];

            if (! in_array($fuente, $links[$key]['fuentes'], true)) {
                $links[$key]['fuentes'][] = $fuente;
            }
        };

        $notaUnt = 'Apoyo contextual o parcial según la matriz preliminar; validar evidencia y metodología.';
        $untCodes = array_column(self::data()['indicadores_unt'], 'Código institucional');

        foreach (self::data()['indicadores_unt'] as $row) {
            foreach (self::splitCodes($row['ICACIT asociado']) as $code) {
                $addLink($row['Código institucional'], 'ICACIT', $code, 'Matriz, hoja "Indicadores UNT"', $notaUnt);
            }
            foreach (self::splitCodes($row['SINEACE asociado']) as $code) {
                $addLink($row['Código institucional'], 'SINEACE', $code, 'Matriz, hoja "Indicadores UNT"', $notaUnt);
            }
        }

        foreach (self::data()['icacit_criterios'] as $row) {
            foreach (self::splitCodes($row['UNT reutilizable']) as $code) {
                if (in_array($code, $untCodes, true)) {
                    $addLink($code, 'ICACIT', $row['Código'], 'Matriz, hoja "ICACIT criterios"', $notaUnt);
                }
            }
        }

        foreach (self::data()['sineace_estandares'] as $row) {
            foreach (self::splitCodes($row['UNT reutilizable']) as $code) {
                if (in_array($code, $untCodes, true)) {
                    $addLink($code, 'SINEACE', $row['Código'], 'Matriz, hoja "SINEACE estándares"', $notaUnt);
                }
            }
        }

        foreach (self::extras() as $extra) {
            $nota = 'Indicador propuesto (no oficial) para apoyar el requisito. '.$extra['advertencia'].'.';
            foreach ($extra['icacit'] as $code) {
                $addLink($extra['codigo'], 'ICACIT', $code, 'Matriz, hoja "Indicadores EXTRA"', $nota);
            }
            foreach ($extra['sineace'] as $code) {
                $addLink($extra['codigo'], 'SINEACE', $code, 'Matriz, hoja "Indicadores EXTRA"', $nota);
            }
        }

        return array_values($links);
    }

    /**
     * Pendientes de validación: la hoja "Brechas y validaciones" más el documento exacto que falta.
     *
     * @return list<array{codigo: string, marco: string, elemento: string, accion: string, prioridad: string, documento: string}>
     */
    public static function pendientes(): array
    {
        $documentos = [
            'CRIT-SIN-2026' => ['SINEACE', 'Anexo técnico del modelo de acreditación universitario 2026 (segunda edición): texto y código oficial de los 53 criterios.'],
            'EVI-SIN-2026' => ['SINEACE', 'Anexo técnico del modelo universitario 2026: especificación oficial de las 52 evidencias.'],
            'IND-SIN-2026' => ['SINEACE', 'Anexo 2026 con las fichas técnicas de los 29 indicadores oficiales (definición, fórmula, valores de referencia).'],
            'AUTO-ICACIT-2027' => ['ICACIT', 'Cuestionario de autoestudio ICACIT 2027 para Ingeniería y adendas de julio de 2026.'],
            'DISC-ICACIT' => ['ICACIT', 'Comunicación o resolución ICACIT que asigne el comité evaluador (Ingeniería o Computación) a Ingeniería Informática UNT.'],
            'INST-UNT' => ['UNT', 'Fichas técnicas oficiales de los 29 indicadores del compendio (fórmulas completas y metas).'],
            'STATUS-ICACIT' => ['ICACIT', 'Resolución o certificado oficial que acredite la situación de acreditación vigente de la escuela.'],
        ];

        return array_map(static fn (array $row): array => [
            'codigo' => $row['ID'],
            'marco' => $documentos[$row['ID']][0] ?? 'UNT',
            'elemento' => $row['Elemento'],
            'accion' => $row['Acción concreta'],
            'prioridad' => $row['Prioridad'],
            'documento' => $documentos[$row['ID']][1] ?? 'Documento oficial por identificar.',
        ], self::data()['brechas']);
    }

    /** @return list<string> */
    private static function splitCodes(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $codes = [];

        foreach (preg_split('/[;,]/', $value) ?: [] as $part) {
            $part = trim($part);

            if ($part !== '' && preg_match('/^[A-Za-z0-9][A-Za-z0-9.\/\-]*$/', $part) === 1) {
                $codes[] = $part;
            }
        }

        return $codes;
    }
}
