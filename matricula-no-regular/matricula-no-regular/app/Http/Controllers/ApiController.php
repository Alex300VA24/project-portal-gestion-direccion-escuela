<?php

namespace App\Http\Controllers;

use App\Services\DataStore;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    public function buscar(Request $r, DataStore $store)
    {
        $q = Str::lower(Str::ascii(trim((string) $r->query('q'))));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $res = collect($store->cases())->filter(function ($c) use ($q) {
            $hay = Str::lower(Str::ascii($c['nombre'].' '.$c['codigo'].' '.$c['curso']));

            return str_contains($hay, $q);
        })->take(8)->map(fn ($c) => [
            'nombre' => $c['nombre'], 'codigo' => $c['codigo'], 'curso' => $c['curso'],
            'estado' => $c['estado'], 'url' => route('bitacora', [$c['codigo'], 'caso' => $c['id']]),
        ])->values();

        return response()->json($res);
    }

    public function descartar(string $key, DataStore $store)
    {
        $store->dismissAlert($key);

        return response()->json(['ok' => true]);
    }
}
