<?php

namespace App\Modules\Calidad\Services;

use App\Modules\Calidad\Database\Catalog\MatrizCatalog;
use App\Modules\Calidad\Database\Catalog\UntCatalog;

/**
 * Ruta interna de preparación documental y registro de procedencia.
 *
 * Los pasos ayudan a organizar el trabajo. No sustituyen la evaluación de la UNT,
 * ICACIT o SINEACE ni convierten una evidencia cargada en cumplimiento.
 */
final class AccreditationRoadmapService
{
    /** @return list<array{title:string, action:string, output:string, documents:list<string>}> */
    public function steps(string $framework): array
    {
        return match ($framework) {
            'UNT' => [
                $this->step('Confirmar la versión institucional', 'Validar el compendio, el mapa institucional y las fichas técnicas vigentes con la Dirección de Escuela.', 'Versión y responsables confirmados', ['Compendio institucional', 'Mapa de procesos UNT vigente', 'Fichas técnicas de los 29 indicadores']),
                $this->step('Ordenar procesos y documentos', 'Relacionar cada procedimiento y formato con el proceso que lo usa, sin completar códigos cortados.', 'Inventario documental por proceso', ['Procedimientos institucionales', 'Formatos y registros', 'Control de versión y vigencia']),
                $this->step('Recolectar datos del periodo', 'Definir fuente, responsable, cohorte y fecha de corte antes de registrar una medición.', 'Datos trazables del periodo', ['Registros académicos', 'Informes del responsable', 'Evidencia del corte']),
                $this->step('Calcular y validar', 'Aplicar solo fórmulas verificadas. Si falta fórmula o denominador, registrar sin datos o no calculable.', 'Resultado con calidad de dato', ['Ficha técnica aprobada', 'Numerador y denominador', 'Registro de validación']),
                $this->step('Revisar y mejorar', 'Analizar resultados, documentar decisiones y comprobar la eficacia de las acciones.', 'Acta y acción de mejora', ['Acta de revisión', 'Plan de mejora', 'Evidencia de cierre y eficacia']),
            ],
            'ICACIT' => [
                $this->step('Confirmar el marco aplicable', 'Confirmar ciclo 2027, adendas y comité evaluador asignado a Ingeniería Informática.', 'Alcance ICACIT aprobado', ['Criterios ICACIT 2027', 'Adendas de julio de 2026', 'Comunicación de asignación del comité']),
                $this->step('Desglosar requisitos', 'Revisar los nueve criterios, atributos y requisitos curriculares contra el cuestionario aplicable.', 'Matriz requisito-responsable', ['Cuestionario de autoestudio 2027', 'Criterios del programa', 'Matriz de responsabilidades']),
                $this->step('Preparar el portafolio', 'Reunir documentos, muestras y registros con versión, periodo, responsable y permiso de acceso.', 'Portafolio de evidencias', ['Guía del portafolio 2027', 'Reglamentos y actas', 'Rúbricas, muestras e informes']),
                $this->step('Medir y evaluar', 'Vincular indicadores UNT o métricas propuestas con justificación. El comité evalúa el requisito.', 'Evaluación sustentada', ['Resultados de medición', 'Justificación de correspondencias', 'Acta de evaluación']),
                $this->step('Cerrar brechas', 'Priorizar acciones, asignar plazos y verificar su eficacia antes de solicitar evaluación externa.', 'Plan de mejora verificado', ['Registro de brechas', 'Plan de mejora', 'Evidencia de eficacia']),
            ],
            'SINEACE' => [
                $this->step('Validar la norma vigente', 'Usar el modelo universitario CONEAU actualizado por la Resolución 000059-2026 y su directiva aplicable.', 'Base normativa controlada', ['Resolución 000059-2026', 'Modelo CONEAU, segunda edición', 'Directiva del proceso de acreditación']),
                $this->step('Cargar el detalle oficial', 'Incorporar texto y códigos oficiales antes de evaluar criterios, evidencias o indicadores.', 'Catálogo oficial completo', ['53 criterios oficiales', '52 evidencias oficiales', '29 fichas de indicadores']),
                $this->step('Organizar la autoevaluación', 'Asignar responsables por estándar y definir evidencias, periodos y fuentes de datos.', 'Plan de autoevaluación', ['Matriz de responsabilidades', 'Cronograma', 'Repositorio documental']),
                $this->step('Evaluar con sustento', 'Revisar cada criterio con evidencia vigente. Las correspondencias UNT son apoyo, no conformidad automática.', 'Juicio de autoevaluación', ['Evidencias validadas', 'Indicadores aplicables', 'Actas y sustento evaluador']),
                $this->step('Mejorar y solicitar evaluación', 'Cerrar brechas, verificar eficacia y seguir el procedimiento oficial de evaluación externa.', 'Expediente preparado', ['Plan de mejora', 'Evidencia de eficacia', 'Solicitud y expediente oficial']),
            ],
            default => [],
        };
    }

    /** @return list<array{name:string,type:string,status:string,tone:string,use:string,note:string,url:?string}> */
    public function sources(string $framework): array
    {
        $matrix = $this->source(
            'Matriz de acreditación UNT / ICACIT / SINEACE',
            'Matriz de trabajo local',
            'Preliminar',
            'warning',
            'Aporta correspondencias, brechas y listas de evidencias sugeridas.',
            'No es normativa certificada. Sus relaciones requieren revisión humana.',
        );
        $seed = $this->source(
            'Catálogo inicial del módulo',
            'Extracción auxiliar JSON',
            'Auxiliar',
            'neutral',
            'Permite sembrar el contenido de la matriz sin volver a interpretar el Excel en cada ejecución.',
            'Conserva la advertencia de que el contenido es preliminar.',
        );

        return match ($framework) {
            'UNT' => [
                $this->source(
                    UntCatalog::FUENTE,
                    'Fuente institucional declarada',
                    'Pendiente de anexar',
                    'danger',
                    'Origen declarado para procedimientos, formatos y los 29 códigos UNT.',
                    'El PDF original no está en la carpeta de referencias de esta copia. Validar versión, fórmulas y metas antes de uso oficial.',
                ),
                $matrix,
                $seed,
            ],
            'ICACIT' => [
                $this->source('Criterios de Acreditación para Programas de Pregrado de Ingeniería 2027', 'Fuente oficial ICACIT', 'Oficial consultada', 'success', 'Define los nueve criterios, once atributos y requisitos curriculares de referencia.', 'Debe confirmarse si el comité aplicable al programa es Ingeniería o Computación.', MatrizCatalog::ICACIT_URL),
                $this->source('Adendas a los documentos de acreditación ICACIT del ciclo 2027', 'Fuente oficial ICACIT', 'Oficial consultada', 'success', 'Actualiza los documentos del ciclo 2027 y remite al cuestionario y guía de portafolio.', 'La aplicación debe validarse con el coordinador y el comité asignado.', MatrizCatalog::ICACIT_ADENDAS_URL),
                $matrix,
                $seed,
            ],
            'SINEACE' => [
                $this->source('Resolución de Presidencia N.° 000059-2026-SINEACE/COSUSINEACE-P', 'Fuente oficial SINEACE', 'Oficial consultada', 'success', 'Aprueba la versión actualizada del modelo universitario CONEAU, segunda edición.', 'El detalle oficial debe cargarse desde el modelo y sus anexos; esta aplicación solo resume diez estándares.', MatrizCatalog::SINEACE_URL),
                $this->source('Directiva para la gestión del proceso de acreditación universitaria', 'Fuente oficial SINEACE', 'Oficial consultada', 'success', 'Describe la gestión del proceso de acreditación y evaluación externa.', 'Consultar junto con la norma y el modelo vigente.', 'https://www.gob.pe/institucion/sineace/normas-legales/7626581-000006-2026-sineace-cosusineace-p'),
                $matrix,
                $seed,
            ],
            default => [],
        };
    }

    /** @return array{title:string, action:string, output:string, documents:list<string>} */
    private function step(string $title, string $action, string $output, array $documents): array
    {
        return compact('title', 'action', 'output', 'documents');
    }

    /** @return array{name:string,type:string,status:string,tone:string,use:string,note:string,url:?string} */
    private function source(string $name, string $type, string $status, string $tone, string $use, string $note, ?string $url = null): array
    {
        return compact('name', 'type', 'status', 'tone', 'use', 'note', 'url');
    }
}
