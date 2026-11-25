<?php

namespace App\Http\Controllers;

use App\Services\DataStore;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function data(Request $r, DataStore $store): array
    {
        $cfg = $store->settings();
        $f = [
            'periodo' => $r->query('periodo', $cfg['periodo']),
            'ciclo' => $r->query('ciclo', ''),
            'estado' => $r->query('estado', ''),
            'desde' => $r->query('desde', now()->subDays(90)->toDateString()),
            'hasta' => $r->query('hasta', now()->toDateString()),
        ];
        $cases = array_values(array_filter($store->cases(), fn ($c) => $c['periodo'] === $f['periodo']
            && ($f['ciclo'] === '' || (string) $c['ciclo'] === (string) $f['ciclo'])
            && ($f['estado'] === '' || $c['estado'] === $f['estado'])
        ));
        $ids = array_column($cases, 'id');
        $entries = array_values(array_filter($store->allEntries(), fn ($e) => in_array($e['caso_id'], $ids) && ! $e['auto']
            && substr($e['created_at'], 0, 10) >= $f['desde'] && substr($e['created_at'], 0, 10) <= $f['hasta']
        ));
        $porCurso = $store->porCurso($cases);
        $count = fn (string $k) => collect($cases)->countBy($k)->sortDesc()->all();
        $conSeg = count(array_filter($cases, fn ($c) => $c['entradas'] > 0));

        return [
            'f' => $f, 'cases' => $cases, 'cfg' => $cfg,
            'kpi' => [
                'casos' => count($cases),
                'alumnos' => count(array_unique(array_column($cases, 'codigo'))),
                'cursos' => count($porCurso),
                'regularizados' => count(array_filter($cases, fn ($c) => $c['estado'] === 'Regularizado')),
                'entradas' => count($entries),
                'cobertura' => $cases ? round($conSeg / count($cases) * 100) : 0,
            ],
            'charts' => [
                'cursos' => array_slice($porCurso, 0, 8),
                'motivos' => $count('motivo'),
                'estados' => $count('estado'),
                'ciclos' => collect($cases)->countBy('ciclo')->sortKeys()->all(),
                'categorias' => collect($entries)->countBy('categoria')->all(),
            ],
            'periodos' => array_values(array_unique([$cfg['periodo'], '2026-I', '2025-II'])),
            'ciclosDisp' => range(1, 10),
            'estados' => DataStore::ESTADOS,
        ];
    }

    public function index(Request $r, DataStore $store)
    {
        return view('pages.reports', $this->data($r, $store));
    }

    public function export(Request $r, DataStore $store, string $formato)
    {
        $d = $this->data($r, $store);
        if ($formato === 'pdf') {
            return view('pages.report_print', $d);
        }
        abort_unless($formato === 'excel', 404);
        $cols = ['Código', 'Alumno', 'Curso', 'Ciclo', 'Grupo', 'Matrícula N.º', 'Periodo', 'Motivo', 'Estado', 'Entradas de bitácora'];
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $cols, ';');
        foreach ($d['cases'] as $c) {
            fputcsv($out, [$c['codigo'], $c['nombre'], $c['curso'], $c['ciclo'], $c['grupo'], $c['veces'], $c['periodo'], $c['motivo'], $c['estado'], $c['entradas']], ';');
        }
        rewind($out);
        $csv = stream_get_contents($out);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="reporte-matricula-no-regular-'.$d['f']['periodo'].'.csv"',
        ]);
    }
}
