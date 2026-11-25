<?php

namespace App\Http\Controllers;

use App\Services\DataStore;
use Illuminate\Http\Request;

class BitacoraController extends Controller
{
    public function show(Request $r, DataStore $store, ?string $codigo = null)
    {
        if (! $codigo) {
            $first = collect($store->cases())->sortBy(fn ($c) => $c['estado'] === 'Riesgo alto' ? 0 : 1)->first();
            abort_unless($first, 404, 'No hay alumnos registrados todavía.');

            return redirect()->route('bitacora', $first['codigo']);
        }
        $student = $store->student($codigo);
        abort_unless($student, 404, 'Alumno no encontrado.');
        $cases = $store->casesOf($codigo);
        $entries = $store->entries($codigo);
        $manual = array_filter($entries, fn ($e) => ! $e['auto']);

        return view('pages.bitacora', [
            'student' => $student,
            'cases' => $cases,
            'selectedCase' => (int) $r->query('caso', $cases[0]['id'] ?? 0),
            'entries' => $entries,
            'stats' => [
                'entradas' => count($manual),
                'ultima' => $manual ? array_values($manual)[0]['created_at'] : null,
                'pendientes' => count(array_filter($entries, fn ($e) => $e['fecha_seguimiento'] && $e['fecha_seguimiento'] >= now()->toDateString())),
            ],
            'allStudents' => collect($store->students())->sortBy('nombre')->values()->all(),
            'categorias' => DataStore::CATEGORIAS,
            'motivos' => DataStore::MOTIVOS,
            'estados' => DataStore::ESTADOS,
        ]);
    }

    public function store(Request $r, string $codigo, DataStore $store)
    {
        $d = $r->validate([
            'caso_id' => ['required', 'integer'],
            'categoria' => ['required', 'in:'.implode(',', DataStore::CATEGORIAS)],
            'motivo' => ['required', 'in:'.implode(',', DataStore::MOTIVOS)],
            'titulo' => ['required', 'string', 'max:90'],
            'observacion' => ['required', 'string', 'min:5', 'max:1500'],
            'acuerdo' => ['nullable', 'string', 'max:600'],
            'fecha_seguimiento' => ['nullable', 'date', 'after_or_equal:today'],
            'fuente' => ['nullable', 'string', 'max:120'],
        ], [
            'titulo.required' => 'Escribe un título breve para la entrada.',
            'observacion.required' => 'Describe la situación.',
            'observacion.min' => 'La observación es demasiado corta.',
            'fecha_seguimiento.after_or_equal' => 'La fecha de revisión no puede ser pasada.',
        ]);
        $caso = $store->caso((int) $d['caso_id']);
        abort_unless($caso && $caso['codigo'] === $codigo, 404);
        $store->addEntry($d);

        return redirect()->route('bitacora', [$codigo, 'caso' => $caso['id']])->with('toast', 'Entrada añadida a la bitácora.');
    }

    public function destroy(int $id, DataStore $store)
    {
        $entry = collect($store->allEntries())->firstWhere('id', $id);
        abort_unless($entry, 404);
        $store->deleteEntry($id);

        return redirect()->route('bitacora', $entry['codigo'])->with('toast', 'Entrada eliminada.');
    }
}
