<?php

namespace App\Http\Controllers;

use App\Services\DataStore;

class SecretariaController extends Controller
{
    public function index(DataStore $store)
    {
        $cases = $store->cases();

        return view('pages.secretaria.dashboard', [
            'kpi' => [
                'alumnos' => count(array_unique(array_column($cases, 'codigo'))),
                'casos' => count($cases),
                'criticos' => count(array_filter($cases, fn ($c) => $c['estado'] === 'Riesgo alto')),
                'seguimiento' => count(array_filter($cases, fn ($c) => $c['estado'] === 'En seguimiento')),
            ],
        ]);
    }
}
