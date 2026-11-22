<?php

namespace App\Modules\Calidad\Database\Catalog;

/**
 * Catálogo institucional UNT transcrito del "Compendio de Funciones, Procedimientos
 * e Indicadores del Directorado de Escuela Profesional" (págs. 1–9).
 *
 * Reglas de transcripción:
 *  - Códigos y nombres de indicador se copian tal como figuran en la tabla de las págs. 7–9.
 *  - El PDF trunca la columna "Fórmula" y casi toda la columna "Meta": se conserva solo el
 *    texto visible (`formula_parcial`) y NUNCA se completa. Toda fórmula queda
 *    `pendiente_validacion` hasta contar con la ficha técnica oficial.
 *  - Metas: solo las cuatro visibles en el PDF (≥ 80, ≥ 70, ≥ 65, ≥ 80). El resto es null.
 *  - Los procesos se deducen del prefijo del código del indicador y de los encabezados de la
 *    sección 2; la columna "Proceso/Macroproceso" del PDF aparece truncada.
 */
final class UntCatalog
{
    public const FUENTE = 'Compendio de Funciones, Procedimientos e Indicadores — Directorado de Escuela Profesional (UNT)';

    public const EDICION = 'Compendio institucional vigente';

    public const TOTAL_INDICADORES = 29;

    public const RESPONSABLE_ROL = 'Director(a) de Escuela Profesional / Director(a) del Programa de Estudio';

    /** @return list<array<string, mixed>> */
    public static function procesos(): array
    {
        $nota = 'Código y nombre completados desde el prefijo del indicador y los encabezados de la sección 2; la columna "Proceso/Macroproceso" del PDF está truncada. Confirmar con el mapa institucional.';

        return [
            ['codigo' => 'M01.01', 'nombre' => 'Gestión Curricular', 'modulo' => 'cotecu', 'orden' => 1, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.01.02.02', 'nombre' => 'Matrícula - Pregrado', 'modulo' => null, 'orden' => 2, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.01.03.01', 'nombre' => 'Ejecución del Plan Curricular', 'modulo' => null, 'orden' => 3, 'estado' => 'parcial', 'nota' => $nota.' El nombre aparece cortado ("Ejecución del Plan Curríc…").'],
            ['codigo' => 'M01.01.04.01', 'nombre' => 'Certificación - Pregrado', 'modulo' => null, 'orden' => 4, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.01.04.02', 'nombre' => 'Graduación - Pregrado', 'modulo' => null, 'orden' => 5, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.03.02.02', 'nombre' => 'Evaluación del Estudiante', 'modulo' => null, 'orden' => 6, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.03.02.04', 'nombre' => 'Investigación Formativa', 'modulo' => 'investigacion_formativa', 'orden' => 7, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.03.04', 'nombre' => 'Titulación - Pregrado', 'modulo' => 'tesis', 'orden' => 8, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.04', 'nombre' => 'Seguimiento al Desempeño de los Estudiantes y Tutoría Académica', 'modulo' => 'seguimiento_estudiante', 'orden' => 9, 'estado' => 'parcial', 'nota' => $nota],
            ['codigo' => 'M01.05', 'nombre' => 'Seguimiento a los Egresados', 'modulo' => 'seguimiento_egresado', 'orden' => 10, 'estado' => 'parcial', 'nota' => $nota],
        ];
    }

    /**
     * @return list<array{
     *   codigo: string, nombre: string, proceso: string, unidad: string, frecuencia: string,
     *   formula_parcial: string, calculo: string, meta_operador: ?string, meta: ?float, pagina: int
     * }>
     */
    public static function indicadores(): array
    {
        $i = static fn (string $codigo, string $nombre, string $proceso, string $unidad, string $frecuencia, string $formula, string $calculo, int $pagina, ?float $meta = null): array => [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'proceso' => $proceso,
            'unidad' => $unidad,
            'frecuencia' => $frecuencia,
            'formula_parcial' => $formula,
            'calculo' => $calculo,
            'meta_operador' => $meta === null ? null : '>=',
            'meta' => $meta,
            'pagina' => $pagina,
        ];

        return [
            // Página 7
            $i('I-M01.01-DPA-004', 'Sílabos visados antes del inicio del semestre (%)', 'M01.01', '%', 'Semestral', '(N° de sílabos visados / ...', 'razon_porcentual', 7, 80.0),
            $i('M01.01.02.02-FI-001', 'Tasa de Retención por Programa de Estudios', 'M01.01.02.02', 'tasa', 'Semestral / Anual', '(N° de estudiantes que c...', 'razon', 7),
            $i('M01.01.02.02-FI-002', 'Porcentaje de estudiantes matriculados que repiten una misma experiencia curricular por programa', 'M01.01.02.02', '%', 'Semestral / Anual', '(N° de estudiantes matri...', 'razon_porcentual', 7),
            $i('M01.01.03.01-FI-007', 'Cumplimiento de la ejecución de PPP (%)', 'M01.01.03.01', '%', 'Semestral / Anual', '(N° de estudiantes que e...', 'razon_porcentual', 7),
            $i('M01.03.02.02/PG-I1', 'Estudiantes desaprobados en cada experiencia curricular (%)', 'M01.03.02.02', '%', 'Semestral', '(N° de estudiantes desa...', 'razon_porcentual', 7),
            $i('M01.03.02.02/PG-I2', 'Estudiantes desaprobados dos o más veces en una experiencia curricular (%)', 'M01.03.02.02', '%', 'Semestral', '(N° de alumnos desapro...', 'razon_porcentual', 7),
            $i('M01.03.02.02/PG-I3', 'Nivel de logro de las competencias del perfil de egreso', 'M01.03.02.02', 'nivel', 'Anual', 'Evaluación cualitativa/cu...', 'cualitativo', 7),
            $i('M01.03.02.04/PG-I1', 'Experiencias curriculares que aplican la investigación formativa (%)', 'M01.03.02.04', '%', 'Semestral', '(N° de EC que aplican in...', 'razon_porcentual', 7),
            // Página 8
            $i('M01.03.02.04/PG-I2', 'Satisfacción de los estudiantes con las estrategias de investigación formativa (%)', 'M01.03.02.04', '%', 'Semestral', '(N° de estudiantes satisf...', 'razon_porcentual', 8),
            $i('M01.03.02.04/PG-I3', 'Nivel de logro de las competencias del perfil de egreso relacionadas con la investigación', 'M01.03.02.04', 'nivel', 'Semestral', 'Informe de docentes seg...', 'cualitativo', 8),
            $i('M01.04/PG-I1', 'Ingresantes que cumplen con el perfil de ingreso (%)', 'M01.04', '%', 'Anual', '(N° de ingresantes que c...', 'razon_porcentual', 8),
            $i('M01.04/PG-I2', 'Estudiantes que logran las COMPETENCIAS GENERALES esperadas (%)', 'M01.04', '%', 'Anual', '(N° de estudiantes que l...', 'razon_porcentual', 8),
            $i('M01.04/PG-I3', 'Estudiantes que logran las COMPETENCIAS ESPECÍFICAS esperadas (%)', 'M01.04', '%', 'Anual', '(N° de estudiantes que l...', 'razon_porcentual', 8),
            $i('M01.04/PG-I4', 'Deserción de estudiantes (%) - Por promoción o cohorte', 'M01.04', '%', 'Semestral', '(N° matriculados semest...', 'razon_porcentual', 8),
            $i('M01.04/PG-I5', 'Estudiantes desaprobados (%) - Por cohorte y por experiencia curricular', 'M01.04', '%', 'Semestral', 'Proporción de estudiant...', 'razon_porcentual', 8),
            $i('M01.04/PG-I6', 'Estudiantes que terminan sus estudios en el tiempo esperado (%)', 'M01.04', '%', 'Anual', '(N° de estudiantes que e...', 'razon_porcentual', 8),
            $i('M01.04/PG-I7', 'Logro de objetivos del programa de tutoría académica y apoyo pedagógico (%)', 'M01.04', '%', 'Anual', 'Evaluación de objetivos ...', 'pendiente', 8),
            $i('M01.04/PG-I8', 'Satisfacción del estudiante con los programas de consejería y tutoría (%)', 'M01.04', '%', 'Anual', 'Encuesta de satisfacción...', 'pendiente', 8),
            // Página 9
            $i('M01.01.04.01-FI-001', 'Certificados de estudios suscritos dentro del plazo (%) - 2007 hacia atrás', 'M01.01.04.01', '%', 'Semestral', '(N° de certificados físico...', 'razon_porcentual', 9, 70.0),
            $i('M01.01.04.02-FI-001', 'Porcentaje de Egresados por año de ingreso dentro de plazos de la malla curricular (%)', 'M01.01.04.02', '%', 'Anual', '(N° Total de egresados / ...', 'razon_porcentual', 9, 65.0),
            $i('M01.01.04.02-FI-002', 'Porcentaje de GRADUADOS por promoción dentro del año posterior al egreso (%)', 'M01.01.04.02', '%', 'Anual', '(N° Total de graduados ...', 'razon_porcentual', 9, 80.0),
            $i('M01.03.04/PG-I1', 'EGRESADOS TITULADOS por promoción o cohorte (%)', 'M01.03.04', '%', 'Anual', '(N° Total de egresados ti...', 'razon_porcentual', 9),
            $i('M01.03.04/PG-I2', 'Egresados titulados dentro de los 12 meses posteriores al egreso/graduación (%)', 'M01.03.04', '%', 'Anual', '(N° titulados dentro de l...', 'razon_porcentual', 9),
            $i('M01.05/PG-I1', 'Egresados de la carrera por promoción (%)', 'M01.05', '%', 'Anual', '(N° de egresados por co...', 'razon_porcentual', 9),
            $i('M01.05/PG-I2', 'Empleabilidad de los egresados (% que trabaja en su carrera)', 'M01.05', '%', 'Anual', '(N° de egresados que tr...', 'razon_porcentual', 9),
            $i('M01.05/PG-I3', 'Cumplimiento de los objetivos educacionales (%)', 'M01.05', '%', 'Anual', '(N° de OE con nivel de lo...', 'razon_porcentual', 9),
            $i('M01.05/PG-I4', 'Satisfacción de los egresados (%)', 'M01.05', '%', 'Anual', '(N° de egresados satisfe...', 'razon_porcentual', 9),
            $i('M01.05/PG-I5', 'Satisfacción de los empleadores (%)', 'M01.05', '%', 'Anual', '(N° de empleadores sati...', 'razon_porcentual', 9),
            $i('M01.05/PG-I6', 'Mejoras en el diseño curricular derivadas de los resultados del seguimiento a egresados', 'M01.05', 'cantidad', 'Anual', 'Cantidad absoluta de me...', 'conteo', 9),
        ];
    }

    /**
     * Procedimientos (sección 2) y formatos (secciones 2 y 3) asociados al Director de Escuela.
     *
     * @return list<array{codigo: string, nombre: string, tipo: string, proceso: ?string, descripcion: ?string}>
     */
    public static function documentos(): array
    {
        $p = static fn (string $codigo, string $nombre, string $proceso): array => ['codigo' => $codigo, 'nombre' => $nombre, 'tipo' => 'procedimiento', 'proceso' => $proceso, 'descripcion' => null];
        $f = static fn (string $codigo, string $nombre, ?string $proceso, ?string $descripcion = null): array => ['codigo' => $codigo, 'nombre' => $nombre, 'tipo' => 'formato', 'proceso' => $proceso, 'descripcion' => $descripcion];

        return [
            $p('PG-M01.05-DCU/PG-01', 'Procedimiento de Seguimiento a los Egresados', 'M01.05'),
            $p('PG-M01.04-DDA/PG-001', 'Procedimiento de Seguimiento al Desempeño de los Estudiantes y Tutoría Académica', 'M01.04'),
            $p('PG-M01.03.02.04-DDA/PG-01', 'Procedimiento de Investigación Formativa', 'M01.03.02.04'),
            $p('PG-M01.03.02.02-DRT/PG-01', 'Procedimiento de Evaluación del Estudiante', 'M01.03.02.02'),
            $p('M01.01.04.02-PR-001 / M01.01.04.02-CA-001', 'Procedimiento de Graduación', 'M01.01.04.02'),

            $f('F-M01.05-DCU/PG-01', 'Listado de Egresados Aptos para Graduarse', 'M01.05', 'Emisión y remisión formal al Decanato.'),
            $f('F-M01.05-DCU/PG-04', 'Informe Estadístico Anual sobre el Estado de los Egresados, Graduados y Titulados', 'M01.05'),
            $f('F-M01.05-DCU/PG-05', 'Informe Semestral y Anual sobre la Evaluación de Resultados de Planes de Acción', 'M01.05'),
            $f('F-M01.05-DCU/PG-06', 'Informe Estadístico Anual y Semestral de Inserción Laboral', 'M01.05'),
            $f('F-M01.05-DCU/PG-007', 'Informe Estadístico Semestral y Anual de la Mejora de la Inserción Laboral de los Egresados', 'M01.05'),
            $f('F-M01.05-DCU/PG-009', 'Informe del Nivel de Logro de las Competencias', 'M01.05'),
            $f('F-M01.05-DCU/PG-10', 'Informe sobre Cambios (mejoras) del Perfil de Egreso', 'M01.05'),
            $f('F-M01.05-DCU/PG-011', 'Informe sobre Cambios (mejoras) de los Objetivos Educacionales', 'M01.05'),
            $f('M01.01.03.01-F-008', 'Seguimiento de la Ejecución Curricular', 'M01.01.03.01'),
            $f('M01.01.03.01-F-00xxxx / F-005', 'Consolidado de Ejecución de la Asignatura', 'M01.01.03.01', 'Código incompleto en el compendio ("F-00xxxx"); confirmar.'),
            $f('F-M01.01-DPA-004', 'Sílabo por Competencias', 'M01.01'),
            $f('F-M01.01-DPA-003', 'Sílabo por Objetivos', 'M01.01'),
            $f('F-M01.03.02.02-DRT/PG-003 / 002', 'Informe de Logro de Competencias', 'M01.03.02.02'),
            $f('M01.01.04.02-F-004', 'Constancia de Aprobación del Trabajo de Investigación', 'M01.01.04.02'),
            $f('M01.01.04.02-F-005', 'Constancia de Expedito', 'M01.01.04.02'),
            $f('F.M01.04-DDA/PG-01', 'Ficha de Análisis del Perfil del Ingresante', 'M01.04'),
            $f('F.M01.04-DDA/PG-02', 'Programa de Nivelación de Competencias de los Ingresantes', 'M01.04'),
            $f('F.M01.04-DDA/PG-03', 'Informe de resultados del Programa de Nivelación', 'M01.04'),
            $f('F.M01.04-DDA/PG-04', 'Plan de trabajo de consejería académica y tutoría', 'M01.04'),
            $f('F.M01.04-DDA/PG-06', 'Hoja de Referencia y Contra-Referencia', 'M01.04'),
            $f('F-M01.03.02.04-DDA/PG-01', 'Modelo de investigación formativa del programa de estudios', 'M01.03.02.04'),
            $f('F-M01.03.02.04-DDA/PG-02', 'Matriz de Competencias, Unidades de Competencia, Capacidades Terminales y Experiencias Curriculares', 'M01.03.02.04'),
        ];
    }
}
