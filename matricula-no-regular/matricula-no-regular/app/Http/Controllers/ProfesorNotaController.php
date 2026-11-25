<?php

namespace App\Http\Controllers;

use App\Models\Nota;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** El profesor revisa las notas que los alumnos registraron en SUS cursos. */
class ProfesorNotaController extends Controller
{
    public function index(Request $r)
    {
        $f = $r->validate([
            'alumno' => ['nullable', 'integer'],
            'curso' => ['nullable', 'string', 'max:150'],
            'periodo' => ['nullable', 'string', 'max:10'],
            'estado' => ['nullable', Rule::in(Nota::ESTADOS)],
        ]);

        $base = Nota::query()->deProfesor($r->user());
        $alumnoIds = (clone $base)->select('user_id');

        return view('pages.profesor.notas', [
            'notas' => (clone $base)->filtrar($f)->with(['alumno:id,name,email', 'revisor:id,name'])
                ->orderByRaw("case estado when 'pendiente' then 0 when 'observada' then 1 else 2 end")
                ->orderByDesc('periodo')->orderBy('curso')->orderBy('id')
                ->paginate(15)->withQueryString(),
            'alumnos' => User::whereIn('id', $alumnoIds)->orderBy('name')->get(['id', 'name']),
            'cursos' => $r->user()->cursosAsignados(),
            'periodos' => (clone $base)->distinct()->orderByDesc('periodo')->pluck('periodo'),
            'f' => $f,
        ]);
    }

    public function update(Request $r, Nota $nota)
    {
        Gate::authorize('revisar', $nota);

        $d = $r->validate([
            'estado' => ['required', Rule::in(Nota::ESTADOS)],
            'comentario' => ['nullable', 'string', 'max:255', 'required_if:estado,'.Nota::OBSERVADA],
        ]);

        $revisada = $d['estado'] !== Nota::PENDIENTE;

        $nota->forceFill([
            'estado' => $d['estado'],
            'comentario_profesor' => $d['estado'] === Nota::OBSERVADA ? $d['comentario'] : null,
            'revisado_por' => $revisada ? $r->user()->id : null,
            'revisado_at' => $revisada ? now() : null,
        ])->save();

        return back()->with('toast', match ($d['estado']) {
            Nota::VALIDADA => 'Nota validada.',
            Nota::OBSERVADA => 'Nota observada: el alumno podrá corregirla.',
            default => 'Nota devuelta a pendiente.',
        });
    }
}
