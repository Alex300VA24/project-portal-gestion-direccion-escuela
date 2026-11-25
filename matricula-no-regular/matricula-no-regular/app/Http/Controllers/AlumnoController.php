<?php

namespace App\Http\Controllers;

use App\Models\Nota;
use Illuminate\Http\Request;

class AlumnoController extends Controller
{
    public function index(Request $r)
    {
        $notas = $r->user()->notas()->orderByDesc('periodo')->orderBy('curso')->get();
        $aprobados = $notas->filter(fn (Nota $n) => $n->aprobada())->count();

        return view('pages.alumno.dashboard', [
            'kpi' => [
                'cursos' => $notas->count(),
                'promedio' => $notas->isEmpty() ? null : round($notas->avg('nota'), 2),
                'aprobados' => $aprobados,
                'desaprobados' => $notas->count() - $aprobados,
            ],
            'recientes' => $r->user()->notas()->latest('updated_at')->limit(5)->get(),
        ]);
    }
}
