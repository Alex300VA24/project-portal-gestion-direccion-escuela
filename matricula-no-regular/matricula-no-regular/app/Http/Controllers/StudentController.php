<?php

namespace App\Http\Controllers;

use App\Services\DataStore;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(DataStore $store)
    {
        $cursos = $store->cursos();

        return view('pages.students', [
            'cases' => $store->cases(),
            'cursos' => $cursos,
            'motivos' => DataStore::MOTIVOS,
            'estados' => DataStore::ESTADOS,
        ]);
    }

    public function store(Request $r, DataStore $store)
    {
        $d = $r->validate([
            'codigo' => ['required', 'digits_between:6,12'],
            'nombre' => ['required', 'string', 'max:120'],
            'curso' => ['required', 'string'],
            'veces' => ['required', 'integer', 'min:2', 'max:3'],
            'motivo' => ['required', 'in:'.implode(',', DataStore::MOTIVOS)],
            'grupo' => ['nullable', 'integer', 'min:1', 'max:9'],
        ], [
            'codigo.required' => 'Ingresa el código del alumno.',
            'codigo.digits_between' => 'El código debe tener solo dígitos (6 a 12).',
            'nombre.required' => 'Ingresa los apellidos y nombres.',
            'curso.required' => 'Selecciona un curso.',
        ]);
        $curso = collect($store->cursos())->firstWhere('curso', $d['curso']);
        if (! $curso) {
            return back()->withErrors(['curso' => 'Curso no válido.'])->withInput();
        }
        $d['ciclo'] = $curso['ciclo'];
        $d['grupo'] = $d['grupo'] ?? 1;
        foreach ($store->casesOf($d['codigo']) as $c) {
            if ($c['curso'] === $d['curso']) {
                return back()->withErrors(['curso' => 'Ese alumno ya está registrado en este curso.'])->withInput();
            }
        }
        $store->addCase($d);

        return redirect()->route('bitacora', $d['codigo'])->with('toast', 'Alumno registrado. Ya puedes iniciar su bitácora.');
    }

    public function update(Request $r, int $id, DataStore $store)
    {
        $d = $r->validate([
            'estado' => ['sometimes', 'in:'.implode(',', DataStore::ESTADOS)],
            'motivo' => ['sometimes', 'in:'.implode(',', DataStore::MOTIVOS)],
        ]);
        abort_unless($store->caso($id), 404);
        $store->updateCase($id, $d);
        if ($r->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('toast', 'Caso actualizado.');
    }

    public function destroy(int $id, DataStore $store)
    {
        abort_unless($store->caso($id), 404);
        $store->deleteCase($id);

        return redirect()->route('alumnos')->with('toast', 'Caso eliminado del seguimiento.');
    }
}
