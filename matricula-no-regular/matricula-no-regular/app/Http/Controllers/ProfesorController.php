<?php

namespace App\Http\Controllers;

use App\Models\Nota;
use Illuminate\Http\Request;

class ProfesorController extends Controller
{
    public function index(Request $r)
    {
        $base = Nota::query()->deProfesor($r->user());

        return view('pages.profesor.dashboard', [
            'kpi' => [
                'cursos' => count($r->user()->cursosAsignados()),
                'pendientes' => (clone $base)->where('estado', Nota::PENDIENTE)->count(),
                'validadas' => (clone $base)->where('estado', Nota::VALIDADA)->count(),
                'observadas' => (clone $base)->where('estado', Nota::OBSERVADA)->count(),
            ],
            'pendientes' => (clone $base)->with('alumno:id,name')->where('estado', Nota::PENDIENTE)->latest('updated_at')->limit(5)->get(),
        ]);
    }
}
