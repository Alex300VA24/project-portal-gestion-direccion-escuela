<?php

namespace App\Http\Controllers;

use App\Services\DataStore;

class DashboardController extends Controller
{
    public function index(DataStore $store)
    {
        $cases = $store->cases();
        $cfg = $store->settings();
        $porCurso = $store->porCurso($cases);
        $top = $porCurso[0] ?? null;
        $criticos = array_filter($cases, fn ($c) => $c['estado'] === 'Riesgo alto');
        $alerts = $store->alerts();

        return view('pages.dashboard', [
            'cases' => $cases,
            'kpi' => [
                'alumnos' => count(array_unique(array_column($cases, 'codigo'))),
                'casos' => count($cases),
                'criticos' => count($criticos),
                'seguimiento' => count(array_filter($cases, fn ($c) => $c['estado'] === 'En seguimiento')),
                'altaRepitencia' => count(array_filter($porCurso, fn ($c) => $c['casos'] >= $cfg['umbral'])),
                'top' => $top,
                'alertas' => count($alerts),
                'alertasAltas' => count(array_filter($alerts, fn ($a) => $a['prioridad'] === 'alta')),
            ],
            'porCurso' => array_slice($porCurso, 0, 5),
            'alerts' => array_slice($alerts, 0, 5),
            'ciclos' => array_values(array_unique(array_column($cases, 'ciclo'))),
            'motivos' => DataStore::MOTIVOS,
            'estados' => DataStore::ESTADOS,
        ]);
    }
}
