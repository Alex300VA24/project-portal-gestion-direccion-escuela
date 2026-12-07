<?php

namespace App\Modules\Calidad\Database\Seeders;

use App\Modules\Calidad\Database\Catalog\MatrizCatalog;
use App\Modules\Calidad\Database\Catalog\UntCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Siembra idempotente (solo inserta lo que falta) de los catálogos de los tres marcos.
 *
 * Nunca inventa requisitos, fórmulas ni metas oficiales: lo que el documento primario no
 * entrega queda NULL o `pendiente_validacion`, y se registra en `calidad.pendiente_validacion`.
 */
final class CalidadCatalogSeeder extends Seeder
{
    private const PROPUESTO = 'Propuesto: la matriz preliminar no aporta definición operativa oficial.';

    /** @var array<string, int> */
    private array $marcos = [];

    /** @var array<string, int> */
    private array $versiones = [];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedMarcosYVersiones();
            $this->seedUnt();
            $this->seedRequisitos('ICACIT', MatrizCatalog::icacitRequisitos());
            $this->seedRequisitos('SINEACE', MatrizCatalog::sineaceRequisitos());
            $this->seedExtras();
            $this->seedCorrespondencias();
            $this->seedPendientes();
        });
    }

    /**
     * Inserta solo si la clave natural no existe: una nueva siembra nunca pisa estados de
     * validación ni datos corregidos por personas.
     *
     * @param  array<string, mixed>  $keys
     * @param  array<string, mixed>  $values
     */
    private function ensure(string $table, array $keys, array $values): void
    {
        if (! DB::table($table)->where($keys)->exists()) {
            DB::table($table)->insert([...$keys, ...$values]);
        }
    }

    private function seedMarcosYVersiones(): void
    {
        $marcos = [
            'UNT' => ['Calidad UNT', 'institucional', 'Indicadores y procedimientos institucionales del Directorado de Escuela Profesional de la UNT.'],
            'ICACIT' => ['ICACIT', 'acreditacion', 'Criterios, atributos del graduado y evidencias de acreditación ICACIT. Marco de referencia, no mapa institucional.'],
            'SINEACE' => ['SINEACE', 'acreditacion', 'Modelo de acreditación universitario SINEACE/CONEAU. Marco de referencia, no mapa institucional.'],
            'EXTRA' => ['Extras propuestos', 'propuesto', 'Mediciones complementarias propuestas internamente (EXT-01…EXT-12); no son indicadores emitidos por una acreditadora.'],
        ];

        foreach ($marcos as $clave => [$nombre, $tipo, $descripcion]) {
            $this->ensure('calidad.marco_calidad', ['clave' => $clave], compact('nombre', 'tipo', 'descripcion'));
            $this->marcos[$clave] = (int) DB::table('calidad.marco_calidad')->where('clave', $clave)->value('id_marco');
        }

        $versiones = [
            'UNT' => [UntCatalog::EDICION, UntCatalog::FUENTE, null, 'preliminar', ['indicadores' => UntCatalog::TOTAL_INDICADORES], 'Códigos y nombres transcritos del compendio; fórmulas y metas pendientes de ficha técnica oficial.'],
            'ICACIT' => ['Ciclo 2027 con adendas de julio de 2026 (referencia de planificación)', 'Documentos de acreditación ICACIT pregrado — Ingeniería', MatrizCatalog::ICACIT_URL, 'preliminar', ['criterios' => 9, 'atributos' => 11], 'Confirmar el comité evaluador (Ingeniería o Computación) y cargar el cuestionario de autoestudio 2027. No se asume acreditación vigente.'],
            'SINEACE' => ['Segunda edición 2026 — modelo universitario CONEAU', 'Resolución 000059-2026 (según la matriz de trabajo; verificar el texto completo)', MatrizCatalog::SINEACE_URL, 'preliminar', ['estandares' => 10, 'criterios' => 53, 'evidencias' => 52, 'indicadores' => 29], 'Solo los 10 estándares figuran como resumen. Criterios, evidencias e indicadores oficiales no están cargados.'],
            'EXTRA' => ['Propuesta interna v1', 'Hoja "Indicadores EXTRA" de la matriz preliminar', null, 'preliminar', ['indicadores' => 12], 'No oficial. Requiere aprobación del comité de calidad.'],
        ];

        foreach ($versiones as $clave => [$edicion, $norma, $url, $estado, $alcance, $notas]) {
            $this->ensure('calidad.version_marco',
                ['id_marco' => $this->marcos[$clave], 'edicion' => $edicion],
                [
                    'norma' => $norma,
                    'url_fuente' => $url,
                    'estado_verificacion' => $estado,
                    'alcance_esperado' => json_encode($alcance, JSON_UNESCAPED_UNICODE),
                    'notas' => $notas,
                ],
            );
            $this->versiones[$clave] = (int) DB::table('calidad.version_marco')
                ->where('id_marco', $this->marcos[$clave])->where('edicion', $edicion)->value('id_version');
        }
    }

    private function seedUnt(): void
    {
        $modulos = DB::table('seguridad.modulo_sistema')->pluck('id_modulo', 'codigo');
        $procesos = [];

        foreach (UntCatalog::procesos() as $proceso) {
            $this->ensure('calidad.proceso', ['codigo' => $proceso['codigo']], [
                'nombre' => $proceso['nombre'],
                'nivel' => 1,
                'id_marco' => $this->marcos['UNT'],
                'id_version_marco' => $this->versiones['UNT'],
                'responsable_rol' => UntCatalog::RESPONSABLE_ROL,
                'fuente' => UntCatalog::FUENTE,
                'estado_verificacion' => $proceso['estado'],
                'nota' => $proceso['nota'],
                'orden' => $proceso['orden'],
            ]);
            $procesos[$proceso['codigo']] = (int) DB::table('calidad.proceso')->where('codigo', $proceso['codigo'])->value('id_proceso');
        }

        $moduloPorProceso = array_column(UntCatalog::procesos(), 'modulo', 'codigo');

        foreach (UntCatalog::indicadores() as $indicador) {
            $modulo = $moduloPorProceso[$indicador['proceso']] ?? null;
            $meta = $indicador['meta'];

            $this->ensure('calidad.indicador',
                ['id_marco_origen' => $this->marcos['UNT'], 'codigo' => $indicador['codigo']],
                [
                    'id_proceso' => $procesos[$indicador['proceso']],
                    'nombre' => $indicador['nombre'],
                    'unidad_medida' => $indicador['unidad'],
                    'frecuencia' => $indicador['frecuencia'],
                    'sentido' => $meta === null ? null : 'Ascendente',
                    'id_modulo_fuente' => $modulo === null ? null : ($modulos[$modulo] ?? null),
                    'responsable_rol' => UntCatalog::RESPONSABLE_ROL,
                    'estado' => 'Activo',
                    'id_version_marco' => $this->versiones['UNT'],
                    'tipo' => 'institucional',
                    'estado_validacion' => 'pendiente_validacion',
                    'tipo_calculo' => $indicador['calculo'],
                    'fuente_documento' => UntCatalog::FUENTE.', pág. '.$indicador['pagina'],
                    'fuente_datos' => $modulo === null ? 'Por definir (SGA u otro registro institucional).' : "Módulo sugerido: {$modulo} (por confirmar).",
                    'usa_cohorte' => str_contains(mb_strtolower($indicador['nombre']), 'cohorte') || str_contains(mb_strtolower($indicador['nombre']), 'promoción'),
                    'meta_referencia' => $meta,
                    'meta_operador' => $indicador['meta_operador'],
                    'meta_fuente' => $meta === null ? null : UntCatalog::FUENTE.', pág. '.$indicador['pagina'].' (columna Frecuencia y Meta)',
                    'nota_validacion' => 'Fórmula truncada en el compendio; obtener la ficha técnica oficial antes de automatizar.'.($meta === null ? ' Meta no visible en el compendio.' : ''),
                ],
            );

            $id = (int) DB::table('calidad.indicador')
                ->where('id_marco_origen', $this->marcos['UNT'])->where('codigo', $indicador['codigo'])->value('id_indicador');

            $this->ensure('calidad.indicador_version', ['id_indicador' => $id, 'version' => 1], [
                'tipo_calculo' => $indicador['calculo'],
                'formula_texto' => null,
                'formula_texto_parcial' => $indicador['formula_parcial'],
                'unidad' => $indicador['unidad'],
                'estado_validacion' => 'pendiente_validacion',
                'fuente' => UntCatalog::FUENTE.', pág. '.$indicador['pagina'],
            ]);
        }

        foreach (UntCatalog::documentos() as $documento) {
            $this->ensure('calidad.documento_proceso', ['codigo' => $documento['codigo']], [
                'id_proceso' => $documento['proceso'] === null ? null : ($procesos[$documento['proceso']] ?? null),
                'nombre' => $documento['nombre'],
                'tipo' => $documento['tipo'],
                'descripcion' => $documento['descripcion'],
                'fuente' => UntCatalog::FUENTE,
            ]);
        }
    }

    /** @param list<array<string, mixed>> $requisitos */
    private function seedRequisitos(string $clave, array $requisitos): void
    {
        $fuente = MatrizCatalog::FUENTE_MATRIZ;
        $ids = [];

        foreach ($requisitos as $requisito) {
            $padre = $requisito['padre'] === null ? null : ($ids[$requisito['padre']] ?? null);

            $this->ensure('calidad.requisito',
                ['id_version' => $this->versiones[$clave], 'codigo' => $requisito['codigo']],
                [
                    'id_padre' => $padre,
                    'codigo_oficial' => null,
                    'tipo' => $requisito['tipo'],
                    'nombre' => $requisito['nombre'],
                    'texto' => $requisito['texto'],
                    'evidencia_sugerida' => $requisito['evidencia'],
                    'cobertura_estimada' => $requisito['cobertura'],
                    'fuente' => $fuente,
                    'estado_verificacion' => 'preliminar',
                    'orden' => $requisito['orden'],
                ],
            );

            $ids[$requisito['codigo']] = (int) DB::table('calidad.requisito')
                ->where('id_version', $this->versiones[$clave])->where('codigo', $requisito['codigo'])->value('id_requisito');
        }
    }

    private function seedExtras(): void
    {
        foreach (MatrizCatalog::extras() as $extra) {
            $this->ensure('calidad.indicador',
                ['id_marco_origen' => $this->marcos['EXTRA'], 'codigo' => $extra['codigo']],
                [
                    'id_proceso' => null,
                    'nombre' => $extra['nombre'],
                    'objetivo' => null,
                    'formula' => $extra['formula'],
                    'unidad_medida' => '%',
                    'frecuencia' => null,
                    'sentido' => null,
                    'responsable_rol' => null,
                    'estado' => 'Activo',
                    'id_version_marco' => $this->versiones['EXTRA'],
                    'tipo' => 'operativo_propuesto',
                    'definicion' => 'Evidencia sugerida: '.$extra['evidencia'].'.',
                    'estado_validacion' => 'propuesto',
                    'tipo_calculo' => 'razon_porcentual',
                    'fuente_documento' => MatrizCatalog::FUENTE_MATRIZ.', hoja "Indicadores EXTRA"',
                    'fuente_datos' => 'Por definir. '.self::PROPUESTO,
                    'nota_validacion' => $extra['advertencia'].'. Umbral, muestra y rúbricas deben validarse localmente; no es fórmula oficial de ICACIT ni SINEACE.',
                ],
            );

            $id = (int) DB::table('calidad.indicador')
                ->where('id_marco_origen', $this->marcos['EXTRA'])->where('codigo', $extra['codigo'])->value('id_indicador');

            $this->ensure('calidad.indicador_version', ['id_indicador' => $id, 'version' => 1], [
                'tipo_calculo' => 'razon_porcentual',
                'formula_texto' => null,
                'formula_texto_parcial' => $extra['formula'],
                'unidad' => '%',
                'estado_validacion' => 'propuesto',
                'fuente' => MatrizCatalog::FUENTE_MATRIZ,
            ]);

            foreach (['numerador' => $extra['numerador'], 'denominador' => $extra['denominador']] as $rol => $definicion) {
                if ($definicion === null) {
                    continue;
                }

                $this->ensure('calidad.indicador_variable', ['id_indicador' => $id, 'codigo_variable' => strtoupper(substr($rol, 0, 3))], [
                    'rol' => $rol,
                    'definicion' => $definicion,
                    'origen_datos' => null,
                    'regla_corte' => null,
                    'estado_validacion' => 'propuesto',
                ]);
            }
        }
    }

    private function seedCorrespondencias(): void
    {
        $indicadores = DB::table('calidad.indicador')->whereIn('id_marco_origen', [$this->marcos['UNT'], $this->marcos['EXTRA']])->pluck('id_indicador', 'codigo');

        foreach (MatrizCatalog::correspondencias() as $link) {
            $idRequisito = DB::table('calidad.requisito')
                ->where('id_version', $this->versiones[$link['marco']])->where('codigo', $link['requisito'])->value('id_requisito');
            $idIndicador = $indicadores[$link['indicador']] ?? null;

            if ($idRequisito === null || $idIndicador === null) {
                continue; // código de la matriz sin contraparte cargada: no se inventa
            }

            $this->ensure('calidad.requisito_indicador',
                ['id_requisito' => $idRequisito, 'id_indicador' => $idIndicador],
                [
                    'relacion' => 'contextual',
                    'justificacion' => $link['nota'].' Pendiente de revisión humana.',
                    'fuente' => implode('; ', $link['fuentes']),
                    'estado_revision' => 'pendiente',
                ],
            );
        }
    }

    private function seedPendientes(): void
    {
        foreach (MatrizCatalog::pendientes() as $pendiente) {
            $clave = in_array($pendiente['marco'], ['UNT', 'ICACIT', 'SINEACE'], true) ? $pendiente['marco'] : 'UNT';

            $this->ensure('calidad.pendiente_validacion', ['codigo' => $pendiente['codigo']], [
                'id_version' => $this->versiones[$clave],
                'elemento' => $pendiente['elemento'],
                'accion' => $pendiente['accion'],
                'documento_requerido' => $pendiente['documento'],
                'prioridad' => $pendiente['prioridad'],
            ]);
        }
    }
}
