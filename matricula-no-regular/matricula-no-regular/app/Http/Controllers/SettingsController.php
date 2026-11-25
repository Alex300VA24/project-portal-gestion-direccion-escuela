<?php

namespace App\Http\Controllers;

use App\Services\DataStore;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(DataStore $store)
    {
        return view('pages.settings');
    }

    public function update(Request $r, DataStore $store)
    {
        $d = $r->validate([
            'director' => ['required', 'string', 'max:100'],
            'cargo' => ['required', 'string', 'max:60'],
            'periodo' => ['required', 'regex:/^\d{4}-(I|II)$/'],
            'umbral' => ['required', 'integer', 'min:1', 'max:20'],
            'dias_alerta' => ['required', 'integer', 'min:1', 'max:60'],
        ], ['periodo.regex' => 'Usa el formato 2026-II.']);
        $store->updateSettings($d);

        return redirect()->route('configuracion')->with('toast', 'Configuración guardada.');
    }

    public function reset(DataStore $store)
    {
        $store->reset();

        return redirect()->route('inicio')->with('toast', 'Datos restablecidos al reporte original de 3.ª matrícula.');
    }
}
