<?php

namespace App\Modules\GestionMatriculas\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Reporte de la matrícula no regular: resumen, casos por curso y listado, en pantalla, PDF y Excel. */
final class ReporteNoRegular
{
    public function __construct(private readonly CasosNoRegulares $casos) {}

    /**
     * @param  array{periodo?: ?int, estado?: ?string, curso?: ?int, veces?: ?int, buscar?: ?string}  $filtros
     * @return array{casos: Collection<int, object>, resumen: array<string, int>, porCurso: list<array<string, mixed>>, periodo: string, generado: string, escuela: string}
     */
    public function datos(array $filtros): array
    {
        $casos = $this->casos->listar($filtros);
        $resumen = [
            'total' => $casos->count(),
            'riesgo' => $casos->where('estado', 'Riesgo alto')->count(),
            'seguimiento' => $casos->where('estado', 'En seguimiento')->count(),
            'sin_contacto' => $casos->where('estado', 'Sin contacto')->count(),
            'regularizados' => $casos->where('estado', 'Regularizado')->count(),
            'tercera' => $casos->where('veces', '>=', 3)->count(),
        ];
        $periodo = ! empty($filtros['periodo'])
            ? (string) DB::table('core.periodo_academico')->where('id_periodo', $filtros['periodo'])->value('codigo')
            : 'Todos los períodos';

        return [
            'casos' => $casos,
            'resumen' => $resumen,
            'porCurso' => $this->casos->porCurso($casos),
            'periodo' => $periodo,
            'generado' => now()->format('d/m/Y H:i'),
            'escuela' => (string) (DB::table('core.escuela_profesional')->orderBy('id_escuela')->value('nombre') ?? 'Escuela Profesional de Ingeniería Informática'),
        ];
    }

    /** @param  array<string, mixed>  $datos */
    public function pdf(array $datos): string
    {
        $opciones = new Options;
        $opciones->set('isRemoteEnabled', false);
        $opciones->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($opciones);
        $pdf->loadHtml(view('modules.gestion-matriculas.reportes.pdf', $datos)->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $pdf->output();
    }

    /** @param  array<string, mixed>  $datos */
    public function excel(array $datos): string
    {
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet()->setTitle('Casos');
        $encabezados = ['Código', 'Estudiante', 'Curso', 'Ciclo', 'Matrícula N.º', 'Motivo', 'Estado', 'Período', 'Entradas de seguimiento'];
        $hoja->fromArray($encabezados, null, 'A1');
        $fila = 2;
        foreach ($datos['casos'] as $c) {
            $hoja->fromArray([$c->codigo, $c->nombre, $c->curso, $c->ciclo, $c->veces, $c->motivo, $c->estado, $c->periodo, $c->entradas], null, 'A'.$fila++);
        }
        $this->estilo($hoja, count($encabezados));

        $porCurso = $libro->createSheet()->setTitle('Por curso');
        $porCurso->fromArray(['Curso', 'Ciclo', 'Casos', 'Índice (%)', 'Regularizados'], null, 'A1');
        $fila = 2;
        foreach ($datos['porCurso'] as $c) {
            $porCurso->fromArray([$c['curso'], $c['ciclo'], $c['casos'], $c['indice'], $c['regularizados']], null, 'A'.$fila++);
        }
        $this->estilo($porCurso, 5);

        $resumen = $libro->createSheet()->setTitle('Resumen');
        $resumen->fromArray([
            ['Escuela', $datos['escuela']], ['Período', $datos['periodo']], ['Generado', $datos['generado']],
            ['Casos', $datos['resumen']['total']], ['Riesgo alto', $datos['resumen']['riesgo']], ['En seguimiento', $datos['resumen']['seguimiento']],
            ['Sin contacto', $datos['resumen']['sin_contacto']], ['Regularizados', $datos['resumen']['regularizados']], ['Tercera matrícula o más', $datos['resumen']['tercera']],
        ], null, 'A1');
        $resumen->getColumnDimension('A')->setWidth(28);
        $resumen->getColumnDimension('B')->setWidth(50);
        $libro->setActiveSheetIndex(0);

        $flujo = fopen('php://temp', 'r+');
        (new Xlsx($libro))->save($flujo);
        rewind($flujo);
        $contenido = stream_get_contents($flujo);
        fclose($flujo);

        return $contenido;
    }

    private function estilo($hoja, int $columnas): void
    {
        $ultima = Coordinate::stringFromColumnIndex($columnas);
        $hoja->getStyle("A1:{$ultima}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $hoja->getStyle("A1:{$ultima}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('17224D');
        for ($i = 1; $i <= $columnas; $i++) {
            $hoja->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
        $hoja->freezePane('A2');
    }
}
