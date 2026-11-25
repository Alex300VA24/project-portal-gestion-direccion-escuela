<?php

namespace App\Http\Controllers;

use App\Models\Nota;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Solo lectura: el director audita las notas, no las edita (no hay rutas de escritura). */
class DirectorNotaController extends Controller
{
    public function index(Request $r)
    {
        $f = $r->validate([
            'alumno' => ['nullable', 'integer'],
            'curso' => ['nullable', 'string', 'max:150'],
            'periodo' => ['nullable', 'string', 'max:10'],
            'estado' => ['nullable', Rule::in(Nota::ESTADOS)],
        ]);

        $base = Nota::query()->filtrar($f);

        return view('pages.director.notas', [
            'notas' => (clone $base)->with(['alumno:id,name,email', 'revisor:id,name'])->orderByDesc('periodo')->orderBy('curso')->orderBy('id')->paginate(15)->withQueryString(),
            'stats' => [
                'registros' => (clone $base)->count(),
                'promedio' => (clone $base)->avg('nota'),
                'aprobados' => (clone $base)->where('nota', '>=', Nota::APROBATORIA)->count(),
            ],
            'alumnos' => User::where('role', User::ALUMNO)->orderBy('name')->get(['id', 'name']),
            'cursos' => Nota::query()->distinct()->orderBy('curso')->pluck('curso'),
            'periodos' => Nota::query()->distinct()->orderByDesc('periodo')->pluck('periodo'),
            'f' => $f,
        ]);
    }
}
