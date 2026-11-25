<?php

namespace App\Http\Controllers;

use App\Models\Nota;
use App\Services\DataStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** El alumno registra y consulta SUS propias notas (el middleware `role:alumno` protege el grupo). */
class AlumnoNotaController extends Controller
{
    public function index(Request $r, DataStore $store)
    {
        $notas = $r->user()->notas()->orderByDesc('periodo')->orderBy('curso')->get();

        $porPeriodo = $notas->groupBy('periodo')->map(fn ($g) => [
            'notas' => $g,
            'promedio' => round($g->avg('nota'), 2),
            'aprobados' => $g->filter(fn (Nota $n) => $n->aprobada())->count(),
        ]);

        return view('pages.alumno.notas', [
            'porPeriodo' => $porPeriodo,
            'cursos' => $store->cursos(),
            'total' => $notas->count(),
        ]);
    }

    public function store(Request $r, DataStore $store)
    {
        $d = $r->validate($this->rules($r, $store));

        $r->user()->notas()->create([
            'curso' => $d['curso'],
            'ciclo' => Nota::cicloDe($d['curso']),
            'periodo' => $d['periodo'],
            'nota' => $d['nota'],
            'observacion' => $d['observacion'] ?? null,
        ]);

        return redirect()->route('alumno.notas.index')->with('toast', 'Nota registrada.');
    }

    public function edit(Nota $nota, DataStore $store)
    {
        Gate::authorize('update', $nota);

        return view('pages.alumno.notas-edit', ['nota' => $nota, 'cursos' => $store->cursos()]);
    }

    public function update(Request $r, Nota $nota, DataStore $store)
    {
        Gate::authorize('update', $nota);

        $d = $r->validate($this->rules($r, $store, $nota));

        $nota->fill([
            'curso' => $d['curso'],
            'ciclo' => Nota::cicloDe($d['curso']),
            'periodo' => $d['periodo'],
            'nota' => $d['nota'],
            'observacion' => $d['observacion'] ?? null,
        ]);
        // Una nota corregida vuelve a la cola de revisión del profesor.
        $nota->forceFill([
            'estado' => Nota::PENDIENTE,
            'revisado_por' => null,
            'revisado_at' => null,
            'comentario_profesor' => null,
        ])->save();

        return redirect()->route('alumno.notas.index')->with('toast', 'Nota actualizada.');
    }

    public function destroy(Nota $nota)
    {
        Gate::authorize('delete', $nota);

        $nota->delete();

        return redirect()->route('alumno.notas.index')->with('toast', 'Nota eliminada.');
    }

    private function rules(Request $r, DataStore $store, ?Nota $nota = null): array
    {
        $cursos = collect($store->cursos())->pluck('curso')->unique()->values()->all();

        return [
            'curso' => [
                'required',
                Rule::in($cursos),
                // Una sola nota final por curso y periodo para cada alumno.
                Rule::unique('notas', 'curso')
                    ->where(fn ($q) => $q->where('user_id', $r->user()->id)->where('periodo', $r->input('periodo')))
                    ->ignore($nota?->id),
            ],
            'periodo' => ['required', 'regex:/^\d{4}-(I|II)$/'],
            'nota' => ['required', 'numeric', 'between:0,20'],
            'observacion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
